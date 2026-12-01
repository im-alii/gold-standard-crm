<?php

namespace App\Services\Telephony;

use App\Models\Transfer;

/**
 * Contract every telephony provider must satisfy for the M0 warm-transfer
 * proof. A provider bridges a vendor's live call to a specific agent;
 * it never just flips a database status.
 */
interface TelephonyProviderInterface
{
    /**
     * Bridge the vendor's live call to the reserved agent and return the
     * provider's call identifiers. Must throw on failure so the reservation
     * is released and the vendor gets a clear reason.
     *
     * @return array{external_call_id: string, legs: array}
     */
    public function bridgeWarmTransfer(Transfer $transfer): array;

    /** Cancel a live or queued transfer on the provider side. */
    public function cancelTransfer(Transfer $transfer, string $reason): bool;

    /** Current provider-side state for a transfer ('ringing', 'answered', ...). */
    public function getCallStatus(Transfer $transfer): string;

    /** Whether this provider can bridge the vendor's existing dialer at all. */
    public function supportsDialerBridge(): bool;
}
