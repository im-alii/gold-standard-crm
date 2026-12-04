<?php

namespace App\Http\Controllers;

use App\Models\Transfer;
use App\Models\User;
use App\Services\Telephony\TransferService;
use App\Services\Telephony\TwilioTelephonyProvider;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use RuntimeException;

/**
 * Public Twilio webhooks (no login — Twilio calls these, not a user).
 * Requests are verified with Twilio's X-Twilio-Signature whenever an
 * Auth Token is configured; with no token there is nothing to check
 * against and the webhook only works in demo mode.
 *
 * Demo flow: the vendor creates a transfer in the Transfer Desk, then
 * calls the shared DID from their phone. This webhook puts the vendor
 * leg in the transfer's conference and dials the agent into it. If the
 * agent is busy the vendor leg holds (Say + Pause + Redirect loop) and
 * joins the conference as soon as the agent frees up.
 */
class TwilioWebhookController extends Controller
{
    /** Inbound call to the shared DID. */
    public function voice(Request $request, TransferService $service): Response
    {
        $this->ensureValidSignature($request);

        $transfer = $this->findPendingTransfer($request->input('From'));

        if ($transfer === null) {
            return $this->twiml('<Say>There is no pending transfer for this number. Goodbye.</Say><Hangup/>');
        }

        $transfer->loadMissing('agent.user');
        $agent = $transfer->agent;

        // The vendor leg is looping back while the agent is dialled.
        if ($transfer->status === 'ringing') {
            return $this->twiml($this->conferenceDial($transfer));
        }

        if ($agent === null || $service->isAgentBusy($agent, $transfer->id)) {
            $this->ensureQueued($transfer);

            return $this->twiml(
                '<Say voice="alice">The agent is busy. Please hold, your call is next in line.</Say>'
                .'<Pause length="20"/>'
                .'<Redirect method="POST">'.e($this->provider()->voiceWebhookUrl()).'</Redirect>'
            );
        }

        try {
            $service->dialAgent($transfer);
        } catch (RuntimeException $exception) {
            $transfer->update(['status' => 'failed', 'failure_reason' => $exception->getMessage(), 'ended_at' => now()]);

            return $this->twiml('<Say>We could not reach the agent. '.e($exception->getMessage()).'</Say><Hangup/>');
        }

        $transfer->callLegs()->create([
            'leg' => 'vendor',
            'started_at' => now(),
            'result' => 'joined',
        ]);

        return $this->twiml($this->conferenceDial($transfer));
    }

    /** Answered agent leg: Twilio fetches this when the agent picks up. */
    public function agentLeg(Request $request, Transfer $transfer): Response
    {
        $this->ensureValidSignature($request);

        if (! in_array($transfer->status, ['ringing', 'answered', 'joined'], true)) {
            return $this->twiml('<Say>This transfer is no longer active. Goodbye.</Say><Hangup/>');
        }

        $transfer->callLegs()->firstOrCreate(
            ['leg' => 'agent', 'result' => 'joined'],
            ['started_at' => now()]
        );

        return $this->twiml($this->conferenceDial($transfer));
    }

    /** Call-status events from Twilio (both legs). Drives the call log. */
    public function statusCallback(Request $request, TransferService $service, Transfer $transfer, string $leg): Response
    {
        $this->ensureValidSignature($request);

        $status = (string) $request->input('CallStatus', '');
        $duration = $request->input('CallDuration');
        $durationSeconds = $duration === null ? null : (int) $duration;
        $callSid = (string) $request->input('CallSid', '');

        match ($status) {
            'initiated', 'ringing' => $this->markRinging($transfer, $callSid),
            'answered', 'in-progress' => $this->markAnswered($transfer, $leg),
            'completed' => $service->finishTransfer($transfer, 'disconnected', $durationSeconds, $callSid ?: null),
            'busy', 'no-answer', 'failed', 'canceled' => $this->markFailed($transfer, $service, $status, $durationSeconds, $callSid),
            default => null,
        };

        return response('', 200);
    }

    protected function findPendingTransfer(?string $from): ?Transfer
    {
        if ($from !== null && $from !== '') {
            $vendorIds = User::where('phone', $from)->first()?->vendorUsers()->pluck('vendor_id');

            if ($vendorIds !== null && $vendorIds->isNotEmpty()) {
                $transfer = Transfer::whereIn('vendor_id', $vendorIds)
                    ->where('status', 'reserved')
                    ->latest()
                    ->first();

                if ($transfer !== null) {
                    return $transfer;
                }
            }
        }

        // Demo fallback: exactly one reserved transfer exists, so it must
        // be this call (the vendor's number was never stored).
        $reserved = Transfer::where('status', 'reserved')->latest()->take(2)->get();

        return $reserved->count() === 1 ? $reserved->first() : null;
    }

    protected function ensureQueued(Transfer $transfer): void
    {
        if ($transfer->queueEntry !== null) {
            return;
        }

        $position = (int) (Transfer::where('agent_id', $transfer->agent_id)
            ->whereHas('queueEntry', fn ($query) => $query->where('status', 'waiting'))
            ->count()) + 1;

        $transfer->queueEntry()->create([
            'agent_id' => $transfer->agent_id,
            'position' => $position,
            'status' => 'waiting',
            'enqueued_at' => now(),
            'expires_at' => now()->addMinutes((int) config('telephony.queue.max_wait_minutes', 5)),
        ]);
    }

    protected function markRinging(Transfer $transfer, string $callSid): void
    {
        if (in_array($transfer->status, ['disconnected', 'failed'], true)) {
            return;
        }

        $transfer->update(['status' => 'ringing']);

        $transfer->callLogs()->update(['status' => 'ringing', 'provider_call_id' => $callSid ?: null]);
    }

    protected function markAnswered(Transfer $transfer, string $leg): void
    {
        if (in_array($transfer->status, ['disconnected', 'failed'], true)) {
            return;
        }

        if ($leg === 'agent') {
            $transfer->update(['status' => 'answered', 'answered_at' => now()]);
            $transfer->callLogs()->update(['status' => 'answered']);
        } else {
            $transfer->update(['status' => 'joined']);
            $transfer->callLogs()->update(['status' => 'joined']);
        }
    }

    protected function markFailed(Transfer $transfer, TransferService $service, string $status, ?int $durationSeconds, string $callSid): void
    {
        $transfer->update(['failure_reason' => 'Twilio call status: '.$status]);

        $service->finishTransfer($transfer, 'failed', $durationSeconds, $callSid ?: null);
    }

    protected function conferenceDial(Transfer $transfer): string
    {
        return '<Dial><Conference>'.e(TwilioTelephonyProvider::conferenceName($transfer)).'</Conference></Dial>';
    }

    protected function twiml(string $inner): Response
    {
        return response(
            '<?xml version="1.0" encoding="UTF-8"?><Response>'.$inner.'</Response>',
            200,
            ['Content-Type' => 'text/xml']
        );
    }

    protected function provider(): TwilioTelephonyProvider
    {
        return app(TwilioTelephonyProvider::class);
    }

    protected function ensureValidSignature(Request $request): void
    {
        if (! $this->provider()->isValidRequest($request)) {
            abort(403, 'Invalid Twilio signature.');
        }
    }
}
