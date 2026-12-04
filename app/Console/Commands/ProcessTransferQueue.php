<?php

namespace App\Console\Commands;

use App\Models\Agent;
use App\Models\QueueEntry;
use App\Services\Telephony\TransferService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

#[Signature('transfers:process-queue')]
#[Description('Expire stale queued transfers and promote the next queued transfer for each free agent.')]
class ProcessTransferQueue extends Command
{
    /**
     * Twilio pushes call status via webhooks, so live statuses need no
     * polling — this command is the safety net, run every minute (see
     * routes/console.php). Order matters: expire first, then promote
     * behind the newly free agents.
     */
    public function handle(TransferService $service): int
    {
        $expired = QueueEntry::where('status', 'waiting')
            ->where('expires_at', '<', now())
            ->get();

        foreach ($expired as $entry) {
            $service->expireQueuedEntry($entry, 'Queued transfer expired — the agent stayed busy past the max wait.');
        }

        $agents = Agent::where('status', 'Available')
            ->whereHas('queueEntries', fn ($query) => $query->where('status', 'waiting'))
            ->get();

        $promoted = 0;

        foreach ($agents as $agent) {
            // A queued 'reserved' transfer does not count as a live call —
            // it IS the queue. Only a ringing/answered/joined transfer
            // blocks promotion.
            if (! $service->hasLiveCall($agent)) {
                if ($service->promoteNextQueued($agent) !== null) {
                    $promoted++;
                }
            }
        }

        $this->info(sprintf(
            'Queue processed: %d expired, %d promoted, %d agents checked.',
            $expired->count(),
            $promoted,
            $agents->count(),
        ));

        return self::SUCCESS;
    }
}
