<?php

namespace App\Services\Telephony;

use App\Models\Agent;
use App\Models\CallLog;
use App\Models\Lead;
use App\Models\QueueEntry;
use App\Models\Transfer;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Owns the transfer state machine: reservation lock, FIFO queue,
 * agent availability, call-log writes and queue promotion. The
 * telephony provider only places/ends the actual voice legs; every
 * database decision lives here so two vendors clicking the same agent
 * in the same second cannot both win the reservation.
 */
class TransferService
{
    /** Transfer statuses that still hold the agent. */
    public const ACTIVE_STATUSES = ['reserved', 'ringing', 'answered', 'joined'];

    public function __construct(
        protected TelephonyProviderInterface $provider,
        protected OneTimeSecretService $secrets,
    ) {}

    /** True when the agent is on another call (or reserved for one). The
     *  transfer being bridged right now does not count against them. */
    public function isAgentBusy(Agent $agent, ?int $exceptTransferId = null): bool
    {
        if ($agent->status !== 'Available') {
            return true;
        }

        return Transfer::where('agent_id', $agent->id)
            ->when($exceptTransferId !== null, fn ($query) => $query->where('id', '!=', $exceptTransferId))
            ->whereIn('status', self::ACTIVE_STATUSES)
            ->exists();
    }

    /** True when the agent is on a live call (ringing/answered/joined).
     *  A queued 'reserved' transfer does not count — it IS the queue. */
    public function hasLiveCall(Agent $agent): bool
    {
        return Transfer::where('agent_id', $agent->id)
            ->whereIn('status', ['ringing', 'answered', 'joined'])
            ->exists();
    }

    /**
     * Reserve an agent for a lead. $type is 'direct' (Transfer Now) or
     * 'queued' (Add to Queue). The caller must already have checked the
     * lead belongs to this vendor. Creates a fresh OneTimeSecret for the
     * transfer and opens a call-log row. The agent is NOT dialled here:
     * for a direct transfer the caller dials next (TransferController
     * calls dialAgent, which transfers the fronter's live VICIdial
     * call); a queued transfer is dialled when promoted.
     *
     * @return array{transfer: Transfer, secret: array{secret_identifier: string, receipt_identifier: string, url: string}|null}
     */
    public function createTransfer(Lead $lead, Agent $agent, string $type, ?User $initiatedBy = null): array
    {
        if (! in_array($type, ['direct', 'queued'], true)) {
            throw new RuntimeException('Unknown transfer type: '.$type);
        }

        return DB::transaction(function () use ($lead, $agent, $type, $initiatedBy) {
            // Row lock: two vendors racing for the same agent serialize
            // here, so only the first reservation wins (M0 demo rule 2).
            $lockedAgent = Agent::whereKey($agent->id)->lockForUpdate()->firstOrFail();

            if ($type === 'direct' && $this->isAgentBusy($lockedAgent)) {
                throw new RuntimeException('Agent '.$lockedAgent->user?->name.' is busy — use Add to Queue instead.');
            }

            if ($type === 'queued') {
                $waiting = QueueEntry::where('agent_id', $lockedAgent->id)
                    ->where('status', 'waiting')
                    ->count();

                $capacity = $lockedAgent->queue_capacity ?? (int) config('telephony.queue.capacity_default', 2);

                if ($waiting >= $capacity) {
                    throw new RuntimeException('Agent '.$lockedAgent->user?->name.' queue is full ('.$capacity.' waiting). Try another agent.');
                }
            }

            $transfer = Transfer::create([
                'lead_id' => $lead->id,
                'vendor_id' => $lead->vendor_id,
                'vendor_user_id' => $initiatedBy?->id,
                'agent_id' => $lockedAgent->id,
                // VICIdial routes by in-group, not by a shared DID in
                // the CRM, so there is no DID to store on the transfer.
                'shared_did' => null,
                'status' => 'reserved',
                'reserved_at' => now(),
            ]);

            // One fresh secret per transfer — direct AND queued. A failure
            // here rolls the reservation back, so a transfer never exists
            // without its mandatory secret (when OTS is configured).
            $secret = $this->secrets->createForTransfer($transfer);

            CallLog::create([
                'transfer_id' => $transfer->id,
                'vendor_id' => $transfer->vendor_id,
                'agent_id' => $transfer->agent_id,
                'team_id' => $lockedAgent->team_id,
                'direction' => 'outbound',
                'status' => 'reserved',
                'transfer_type' => $type,
                'onetime_secret_receipt' => $secret['receipt_identifier'] ?? null,
                'started_at' => now(),
            ]);

            if ($type === 'queued') {
                $position = (int) (QueueEntry::where('agent_id', $lockedAgent->id)
                    ->where('status', 'waiting')
                    ->max('position') ?? 0) + 1;

                QueueEntry::create([
                    'transfer_id' => $transfer->id,
                    'agent_id' => $lockedAgent->id,
                    'position' => $position,
                    'status' => 'waiting',
                    'enqueued_at' => now(),
                    'expires_at' => now()->addMinutes((int) config('telephony.queue.max_wait_minutes', 5)),
                ]);
            }

            return ['transfer' => $transfer, 'secret' => $secret];
        });
    }

    /**
     * Transfer the fronter's live call to the reserved agent (or a
     * queued transfer being promoted). Marks the agent On Call and the
     * transfer ringing. Throws on provider failure.
     */
    public function dialAgent(Transfer $transfer): array
    {
        $transfer->loadMissing('agent.user');
        $agent = $transfer->agent;

        // Dial first, flip state only on success: a failed dial must not
        // leave the agent stuck "On Call" with no live call.
        $result = $this->provider->bridgeWarmTransfer($transfer);

        if ($agent !== null && $agent->status === 'Available') {
            $agent->update(['status' => 'On Call']);
        }

        $transfer->update(['status' => 'ringing']);

        CallLog::where('transfer_id', $transfer->id)
            ->update(['status' => 'ringing', 'provider_call_id' => $result['external_call_id']]);

        return $result;
    }

    /**
     * Promote the next waiting queued transfer for an agent (FIFO) and
     * dial the agent for it. Returns null when the queue is empty.
     */
    public function promoteNextQueued(Agent $agent): ?Transfer
    {
        $entry = QueueEntry::where('agent_id', $agent->id)
            ->where('status', 'waiting')
            ->orderBy('position')
            ->first();

        if ($entry === null) {
            return null;
        }

        $transfer = $entry->transfer;

        $entry->update(['status' => 'ringing']);

        try {
            $this->dialAgent($transfer);
        } catch (RuntimeException $exception) {
            $transfer->update(['status' => 'failed', 'failure_reason' => $exception->getMessage(), 'ended_at' => now()]);
            $entry->update(['status' => 'cancelled', 'cancel_reason' => $exception->getMessage()]);
            $this->releaseAgent($agent);

            return $this->promoteNextQueued($agent);
        }

        return $transfer;
    }

    /**
     * Reconcile one live transfer with the provider (polled by
     * transfers:process-queue — VICIdial pushes no webhooks). Ringing
     * becomes joined once the closer is on the call; a connected call
     * whose closer left becomes disconnected; a transfer still ringing
     * past the no-answer timeout fails with a clear reason so the
     * queue can move on.
     */
    public function syncStatus(Transfer $transfer): void
    {
        if (! in_array($transfer->status, ['ringing', 'answered', 'joined'], true)) {
            return;
        }

        $providerStatus = $this->provider->getCallStatus($transfer);

        if ($providerStatus === 'joined' && $transfer->status === 'ringing') {
            $transfer->update(['status' => 'joined', 'answered_at' => now()]);

            $transfer->callLegs()->firstOrCreate(
                ['leg' => 'agent'],
                ['started_at' => now(), 'result' => 'joined'],
            );

            CallLog::where('transfer_id', $transfer->id)->update(['status' => 'joined']);

            return;
        }

        if ($providerStatus === 'disconnected' && in_array($transfer->status, ['answered', 'joined'], true)) {
            $this->finishTransfer($transfer, 'disconnected');

            return;
        }

        // Still ringing with no sign of the agent: fail it once the
        // no-answer timeout has passed. updated_at tracks the dial
        // here — dialAgent is the last thing that touched a ringing
        // transfer (reserved_at is the creation time, which for a
        // promoted queue entry can be long before the dial).
        if ($transfer->status === 'ringing' && $transfer->updated_at !== null) {
            $timeout = (int) config('telephony.vicidial.no_answer_timeout_seconds', 90);

            if ($transfer->updated_at->diffInSeconds(now()) > $timeout) {
                $transfer->update(['failure_reason' => 'Agent did not answer within '.$timeout.' seconds.']);
                $this->finishTransfer($transfer, 'failed');
            }
        }
    }

    /**
     * Expire a queued transfer that waited past its max wait: the entry
     * becomes expired, the transfer fails with the reason, and the
     * agent's stale On Call state is cleaned up if nothing live is
     * left. No provider call — a queued transfer was never dialled —
     * and no promotion here: the next entry is promoted when the live
     * call in front of it ends.
     */
    public function expireQueuedEntry(QueueEntry $entry, string $reason): void
    {
        $transfer = $entry->transfer;

        DB::transaction(function () use ($entry, $transfer, $reason) {
            $entry->update(['status' => 'expired', 'cancel_reason' => $reason]);

            if ($transfer !== null && ! in_array($transfer->status, ['disconnected', 'failed'], true)) {
                $transfer->update(['status' => 'failed', 'failure_reason' => $reason, 'ended_at' => now()]);

                CallLog::where('transfer_id', $transfer->id)->update(['status' => 'failed', 'ended_at' => now()]);
            }

            $this->releaseAgent($entry->agent);
        });
    }

    /**
     * End a transfer (call completed / failed / no-answer). Idempotent:
     * duplicate status checks are ignored. Frees the agent and
     * promotes the next queued transfer for them.
     */
    public function finishTransfer(Transfer $transfer, string $status, ?int $durationSeconds = null, ?string $providerCallId = null): void
    {
        if (in_array($transfer->status, ['disconnected', 'failed'], true)) {
            return;
        }

        $terminal = $status === 'failed' ? 'failed' : 'disconnected';

        DB::transaction(function () use ($transfer, $terminal, $durationSeconds, $providerCallId) {
            $transfer->update([
                'status' => $terminal,
                'ended_at' => now(),
                'failure_reason' => $terminal === 'failed' ? ($transfer->failure_reason ?? 'Call ended without connecting.') : $transfer->failure_reason,
            ]);

            $transfer->callLegs()->whereNull('ended_at')->update([
                'ended_at' => now(),
                'result' => $terminal,
            ]);

            CallLog::where('transfer_id', $transfer->id)->update(array_filter([
                'status' => $terminal,
                'ended_at' => now(),
                'duration_seconds' => $durationSeconds,
                'provider_call_id' => $providerCallId,
            ], fn ($value) => $value !== null));

            $agent = $transfer->agent;
            $this->releaseAgent($agent);

            if ($agent !== null) {
                $this->promoteNextQueued($agent);
            }
        });
    }

    /** Cancel a live or queued transfer on the provider side and locally. */
    public function cancelTransfer(Transfer $transfer, string $reason): void
    {
        if (in_array($transfer->status, ['disconnected', 'failed'], true)) {
            return;
        }

        try {
            $this->provider->cancelTransfer($transfer, $reason);
        } catch (RuntimeException) {
            // Provider-side cancel is best-effort; the local state still
            // has to be released so the agent is not stuck.
        }

        DB::transaction(function () use ($transfer, $reason) {
            $transfer->update([
                'status' => 'failed',
                'failure_reason' => $reason,
                'ended_at' => now(),
            ]);

            $transfer->queueEntry()->update([
                'status' => 'cancelled',
                'cancel_reason' => $reason,
            ]);

            CallLog::where('transfer_id', $transfer->id)->update([
                'status' => 'failed',
                'ended_at' => now(),
            ]);

            $agent = $transfer->agent;
            $this->releaseAgent($agent);

            if ($agent !== null) {
                $this->promoteNextQueued($agent);
            }
        });
    }

    protected function releaseAgent(?Agent $agent): void
    {
        if ($agent === null) {
            return;
        }

        if ($agent->status !== 'On Call') {
            return;
        }

        $stillActive = Transfer::where('agent_id', $agent->id)
            ->whereIn('status', self::ACTIVE_STATUSES)
            ->exists();

        if (! $stillActive) {
            $agent->update(['status' => 'Available']);
        }
    }
}
