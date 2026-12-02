<?php

namespace App\Console\Commands;

use App\Models\Agent;
use App\Models\QueueEntry;
use App\Models\Transfer;
use App\Services\Telephony\TransferService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('transfers:process-queue')]
#[Description('Expire stale queued transfers, sync live transfer statuses with VICIdial, and promote the next queued transfer for each free agent.')]
class ProcessTransferQueue extends Command
{
    /**
     * VICIdial pushes no webhooks, so the CRM polls instead — run this
     * every minute (see routes/console.php). Order matters: expire
     * first, then sync (a finished live call frees its agent), then
     * promote behind the newly free agents.
     */
    public function handle(TransferService $service): int
    {
        $expired = QueueEntry::where('status', 'waiting')
            ->where('expires_at', '<', now())
            ->get();

        foreach ($expired as $entry) {
            $service->expireQueuedEntry($entry, 'Queued transfer expired — the agent stayed busy past the max wait.');
        }

        $live = Transfer::whereIn('status', ['ringing', 'answered', 'joined'])->get();

        foreach ($live as $transfer) {
            $service->syncStatus($transfer);
        }

        $agents = Agent::where('status', 'Available')
            ->whereHas('queueEntries', fn ($query) => $query->where('status', 'waiting'))
            ->get();

        foreach ($agents as $agent) {
            // A queued 'reserved' transfer does not count as a live call —
            // it IS the queue. Only a ringing/answered/joined transfer
            // blocks promotion.
            if (! $service->hasLiveCall($agent)) {
                $service->promoteNextQueued($agent);
            }
        }

        $this->info(sprintf(
            'Queue processed: %d expired, %d live synced, %d agents checked for promotion.',
            $expired->count(),
            $live->count(),
            $agents->count(),
        ));

        return self::SUCCESS;
    }
}
