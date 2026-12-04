<?php

namespace App\Services\Telephony;

use App\Models\Transfer;

/**
 * Demo-mode provider for Phase 0 only. It walks a transfer through the
 * observable legs (reserved -> ringing -> answered -> joined -> vendor_left
 * -> disconnected) in the database so the queue and screen-pop logic can be
 * exercised — but it places NO real voice call. The spec is explicit that
 * this does NOT count as the M0 telephony proof; M0 needs a real telephony provider.
 */
class NullTelephonyProvider implements TelephonyProviderInterface
{
    public function bridgeWarmTransfer(Transfer $transfer): array
    {
        $externalCallId = 'demo-'.$transfer->id.'-'.now()->format('YmdHis');

        $transfer->callLegs()->createMany([
            ['leg' => 'vendor', 'started_at' => now(), 'result' => 'joined'],
            ['leg' => 'client', 'started_at' => now(), 'result' => 'joined'],
            ['leg' => 'agent', 'started_at' => now(), 'result' => 'joined'],
        ]);

        $transfer->update([
            'status' => 'joined',
            'external_call_id' => $externalCallId,
            'answered_at' => now(),
        ]);

        return [
            'external_call_id' => $externalCallId,
            'legs' => ['vendor', 'client', 'agent'],
            'demo_mode' => true,
        ];
    }

    public function cancelTransfer(Transfer $transfer, string $reason): bool
    {
        $transfer->update(['status' => 'failed', 'failure_reason' => $reason, 'ended_at' => now()]);

        return true;
    }

    public function getCallStatus(Transfer $transfer): string
    {
        return $transfer->status;
    }

    public function supportsDialerBridge(): bool
    {
        return false;
    }
}
