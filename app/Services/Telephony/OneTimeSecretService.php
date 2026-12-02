<?php

namespace App\Services\Telephony;

use App\Models\OneTimeSecretRecord;
use App\Models\Transfer;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * One fresh OneTimeSecret per transfer — direct AND queued. Only metadata
 * is stored (the receipt identifier + expiry); the secret value and the
 * shareable link are never written to the database, logs or analytics.
 * The shareable link is returned to the caller once, for the vendor to
 * hand to that agent, and then forgotten.
 */
class OneTimeSecretService
{
    /**
     * Create the secret for a transfer and store its metadata.
     * Returns null when OneTimeSecret is not configured at all (demo
     * fallback — the transfer still proceeds, without a secret).
     * Throws when credentials exist but the API call fails, so the
     * caller can release the reservation instead of transferring
     * without the mandatory secret.
     *
     * @return array{secret_identifier: string, receipt_identifier: string, url: string}|null
     */
    public function createForTransfer(Transfer $transfer): ?array
    {
        $resolved = OneTimeSecretConfig::resolve();

        if (empty($resolved['username']) || empty($resolved['api_token'])) {
            return null;
        }

        $lead = $transfer->lead;
        $agentName = $transfer->agent?->user?->name ?? 'agent';

        $payload = sprintf(
            'Gold Standard transfer #%d — client %s (%s), coverage %s. Agent: %s. Vendor: %s.',
            $transfer->id,
            $lead?->client_name ?? 'unknown',
            $lead?->state ?? 'n/a',
            $lead?->coverage_amount ?? 'n/a',
            $agentName,
            $transfer->vendor?->name ?? 'unknown',
        );

        $response = Http::withBasicAuth($resolved['username'], $resolved['api_token'])
            ->post(OneTimeSecretConfig::baseUrl($resolved['region']).'/secret/conceal', [
                'secret' => [
                    'secret' => $payload,
                    'ttl' => $resolved['ttl_seconds'],
                ],
            ]);

        if (! $response->successful()) {
            throw new RuntimeException('OneTimeSecret could not create the transfer secret (HTTP '.$response->status().').');
        }

        // Per the OTS API docs: record.secret.identifier is the key to
        // share; record.receipt.identifier is owner-only (burn/status).
        $secretIdentifier = (string) $response->json('record.secret.identifier');
        $receiptIdentifier = (string) $response->json('record.receipt.identifier');

        if ($secretIdentifier === '' || $receiptIdentifier === '') {
            throw new RuntimeException('OneTimeSecret returned an unexpected response while creating the transfer secret.');
        }

        OneTimeSecretRecord::create([
            'transfer_id' => $transfer->id,
            'provider_ref' => $receiptIdentifier,
            'expires_at' => now()->addSeconds($resolved['ttl_seconds']),
        ]);

        return [
            'secret_identifier' => $secretIdentifier,
            'receipt_identifier' => $receiptIdentifier,
            'url' => 'https://'.$resolved['region'].'.onetimesecret.com/secret/'.$secretIdentifier,
        ];
    }
}
