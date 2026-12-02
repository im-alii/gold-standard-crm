<?php

namespace App\Services\Telephony;

use App\Models\Transfer;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class VicidialTelephonyProvider implements TelephonyProviderInterface
{
    /**
     * Warm-transfer the fronter's live VICIdial call to the reserved
     * closer agent: Agent API transfer_conference with LOCAL_CLOSER.
     * The fronter is the vendor user who created the transfer
     * (transfer->vendorUser->vicidial_user) and must be on a live call
     * in VICIdial; the closer is reached by their phone number
     * (AGENTDIRECT) in the configured closer in-group. Throws when
     * VICIdial is not configured, a login/phone is missing, or the API
     * rejects the request — the caller must then release the
     * reservation and tell the vendor why.
     *
     * VICIdial answers plain text: success starts with "SUCCESS:",
     * failures with "ERROR:" / "NOTICE:". Calls are GET with query
     * parameters, exactly as the API docs show them. The in-group is
     * sent as `ingroup`: verify that parameter name against the live
     * server's AGENT_API.txt if LOCAL_CLOSER ever rejects it — some
     * installs route by the fronter's campaign in-group instead.
     *
     * @return array{external_call_id: string, legs: array}
     */
    public function bridgeWarmTransfer(Transfer $transfer): array
    {
        $resolved = VicidialConfig::resolve();

        if (empty($resolved['base_url']) || empty($resolved['api_user']) || empty($resolved['api_pass'])) {
            throw new RuntimeException('VICIdial is not configured: set the server URL, API user and API password in Admin > Settings (or .env).');
        }

        $transfer->loadMissing(['vendorUser', 'agent.user']);

        $fronter = $transfer->vendorUser?->vicidial_user;

        if (empty($fronter)) {
            throw new RuntimeException('The vendor ('.($transfer->vendorUser?->name ?? 'unknown').') has no VICIdial login on file, so VICIdial cannot find their live call. Set it in Admin > Users.');
        }

        $closer = $transfer->agent?->user;

        if (empty($closer?->vicidial_user)) {
            throw new RuntimeException('Agent '.($closer?->name ?? 'unknown').' has no VICIdial login on file. Set it in Admin > Users.');
        }

        if (empty($closer->phone)) {
            throw new RuntimeException('Agent '.($closer->name ?? 'unknown').' has no phone number on file, so VICIdial cannot reach them (AGENTDIRECT).');
        }

        // The transfer only works while the fronter is on a live call.
        // A clear "not on a call" from agent_stats fails fast with a
        // usable reason; an inconclusive answer still attempts the
        // transfer and lets VICIdial itself report the problem.
        if ($this->fronterIsOnCall($fronter) === false) {
            throw new RuntimeException('The vendor ('.($transfer->vendorUser?->name ?? 'unknown').') is not on a live call in VICIdial right now. Take the lead\'s call in VICIdial first, then click Transfer Now.');
        }

        $response = Http::get(VicidialConfig::agentApiUrl(), [
            'source' => 'gold-standard-crm',
            'user' => $resolved['api_user'],
            'pass' => $resolved['api_pass'],
            'agent_user' => $fronter,
            'function' => 'transfer_conference',
            'value' => 'LOCAL_CLOSER',
            'phone_number' => $closer->phone,
            'ingroup' => $resolved['closer_ingroup'],
        ]);

        if (! $response->successful() || ! str_contains($response->body(), 'SUCCESS')) {
            throw new RuntimeException('VICIdial could not transfer the call: '.$response->body().' Check that the API user has the transfer_conference function allowed (user_level 8+).');
        }

        // transfer_conference returns no call id, only SUCCESS — so the
        // idempotency key is generated here.
        $externalCallId = 'vicidial-'.$transfer->id.'-'.now()->format('YmdHis');

        $transfer->update(['external_call_id' => $externalCallId]);

        return [
            'external_call_id' => $externalCallId,
            'legs' => ['agent'],
        ];
    }

    /**
     * Hang up the fronter's live call (best-effort). Returns false when
     * VICIdial is not configured or there is no fronter session to end.
     */
    public function cancelTransfer(Transfer $transfer, string $reason): bool
    {
        $resolved = VicidialConfig::resolve();

        if (empty($resolved['base_url']) || empty($resolved['api_user']) || empty($resolved['api_pass'])) {
            return false;
        }

        $transfer->loadMissing('vendorUser');

        $fronter = $transfer->vendorUser?->vicidial_user;

        if (empty($fronter)) {
            return false;
        }

        $response = Http::get(VicidialConfig::agentApiUrl(), [
            'source' => 'gold-standard-crm',
            'user' => $resolved['api_user'],
            'pass' => $resolved['api_pass'],
            'agent_user' => $fronter,
            'function' => 'external_hangup',
        ]);

        return $response->successful() && str_contains($response->body(), 'SUCCESS');
    }

    /**
     * Current state for a transfer, from the closer's live agent status
     * (Non-Agent API agent_stats). On a call => joined; off the call
     * after having been connected => disconnected; anything else (or an
     * API failure) => the stored transfer status. The agent_stats
     * format varies by VICIdial version, so the read is a best-effort
     * token check, never a hard parse.
     */
    public function getCallStatus(Transfer $transfer): string
    {
        $resolved = VicidialConfig::resolve();

        if (empty($resolved['base_url']) || empty($resolved['api_user']) || empty($resolved['api_pass'])) {
            return $transfer->status;
        }

        $transfer->loadMissing('agent.user');

        $closer = $transfer->agent?->user?->vicidial_user;

        if (empty($closer)) {
            return $transfer->status;
        }

        $response = Http::get(VicidialConfig::nonAgentApiUrl(), [
            'source' => 'gold-standard-crm',
            'user' => $resolved['api_user'],
            'pass' => $resolved['api_pass'],
            'function' => 'agent_stats',
            'agent_user' => $closer,
        ]);

        if (! $response->successful()) {
            return $transfer->status;
        }

        $onCall = static::agentIsOnCall($response->body());

        if ($onCall === true) {
            return 'joined';
        }

        if ($onCall === false && in_array($transfer->status, ['answered', 'joined'], true)) {
            return 'disconnected';
        }

        return $transfer->status;
    }

    /**
     * VICIdial IS the dialer: the vendor's live call is bridged from
     * inside VICIdial itself, so no separate dialer bridge is needed.
     */
    public function supportsDialerBridge(): bool
    {
        return true;
    }

    /**
     * Is the fronter on a live call right now? Null when VICIdial
     * cannot be reached or the answer is inconclusive — the caller
     * then attempts the transfer and lets VICIdial report the problem.
     */
    protected function fronterIsOnCall(string $fronterUser): ?bool
    {
        $resolved = VicidialConfig::resolve();

        $response = Http::get(VicidialConfig::nonAgentApiUrl(), [
            'source' => 'gold-standard-crm',
            'user' => $resolved['api_user'],
            'pass' => $resolved['api_pass'],
            'function' => 'agent_stats',
            'agent_user' => $fronterUser,
        ]);

        if (! $response->successful()) {
            return null;
        }

        return static::agentIsOnCall($response->body());
    }

    /**
     * Best-effort read of a VICIdial agent's live state from an
     * agent_stats response body. True = on a call (INCALL), false = a
     * clear idle state (READY/PAUSED/QUEUE) with no INCALL, null =
     * inconclusive (unparseable body — the caller decides what to do).
     */
    public static function agentIsOnCall(string $body): ?bool
    {
        $upper = strtoupper($body);

        if (str_contains($upper, 'INCALL')) {
            return true;
        }

        if (str_contains($upper, 'READY') || str_contains($upper, 'PAUSED') || str_contains($upper, 'QUEUE')) {
            return false;
        }

        return null;
    }
}
