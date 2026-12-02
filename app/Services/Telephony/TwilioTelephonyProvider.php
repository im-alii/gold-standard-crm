<?php

namespace App\Services\Telephony;

use App\Models\Transfer;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class TwilioTelephonyProvider implements TelephonyProviderInterface
{
    /**
     * Dial the reserved agent's phone from the shared DID and join them
     * into the transfer's conference when they answer. The vendor leg is
     * already in that conference (placed there by the inbound webhook).
     * Throws when Twilio is not configured, the agent has no phone, or
     * the Calls API rejects the request — the caller must then release
     * the reservation and tell the vendor why.
     *
     * @return array{external_call_id: string, legs: array}
     */
    public function bridgeWarmTransfer(Transfer $transfer): array
    {
        $resolved = TwilioConfig::resolve();

        if (empty($resolved['account_sid']) || empty($resolved['auth_token'])) {
            throw new RuntimeException('Twilio is not configured: set the Account SID and Auth Token in Admin > Settings (or .env).');
        }

        $agentPhone = $transfer->agent?->user?->phone;

        if (empty($agentPhone)) {
            throw new RuntimeException('Agent '.$transfer->agent?->user?->name.' has no phone number on file, so Twilio cannot dial them.');
        }

        $from = TwilioConfig::sharedDid();

        if (empty($from)) {
            throw new RuntimeException('Twilio is not configured: set the Twilio phone number (shared DID) in Admin > Settings (or .env).');
        }

        $response = Http::withBasicAuth($resolved['account_sid'], $resolved['auth_token'])
            ->asForm()
            ->post(TwilioConfig::baseUrl().'/Calls.json', [
                'To' => $agentPhone,
                'From' => $from,
                'Url' => $this->agentLegUrl($transfer),
                'Method' => 'POST',
                'StatusCallback' => $this->statusCallbackUrl($transfer, 'agent'),
                'StatusCallbackMethod' => 'POST',
                'StatusCallbackEvent' => ['initiated', 'ringing', 'answered', 'completed'],
            ]);

        if (! $response->successful()) {
            throw new RuntimeException('Twilio rejected the agent call: '.$response->body());
        }

        $callSid = (string) $response->json('sid');

        $transfer->update(['external_call_id' => $callSid]);

        return [
            'external_call_id' => $callSid,
            'legs' => ['agent'],
        ];
    }

    public function cancelTransfer(Transfer $transfer, string $reason): bool
    {
        $resolved = TwilioConfig::resolve();

        if (empty($resolved['account_sid']) || empty($resolved['auth_token']) || empty($transfer->external_call_id)) {
            return false;
        }

        $response = Http::withBasicAuth($resolved['account_sid'], $resolved['auth_token'])
            ->asForm()
            ->post(TwilioConfig::baseUrl().'/Calls/'.$transfer->external_call_id.'.json', [
                'Status' => 'completed',
            ]);

        return $response->successful();
    }

    public function getCallStatus(Transfer $transfer): string
    {
        $resolved = TwilioConfig::resolve();

        if (empty($resolved['account_sid']) || empty($resolved['auth_token']) || empty($transfer->external_call_id)) {
            return $transfer->status;
        }

        $response = Http::withBasicAuth($resolved['account_sid'], $resolved['auth_token'])
            ->get(TwilioConfig::baseUrl().'/Calls/'.$transfer->external_call_id.'.json');

        return $response->successful() ? (string) $response->json('status', $transfer->status) : $transfer->status;
    }

    public function supportsDialerBridge(): bool
    {
        return true;
    }

    /** Conference room name for a transfer: the vendor leg and agent leg meet here. */
    public static function conferenceName(Transfer $transfer): string
    {
        return 'transfer-'.$transfer->id;
    }

    public function voiceWebhookUrl(): string
    {
        return TwilioConfig::webhookBaseUrl().route('twilio.webhooks.voice', [], false);
    }

    public function agentLegUrl(Transfer $transfer): string
    {
        return TwilioConfig::webhookBaseUrl().route('twilio.webhooks.agent-leg', ['transfer' => $transfer->id], false);
    }

    public function statusCallbackUrl(Transfer $transfer, string $leg): string
    {
        // transfer + leg live in the URL path (not the query string):
        // Symfony normalizes (sorts) query strings when the request is
        // built, which would break Twilio's signature check.
        return TwilioConfig::webhookBaseUrl().route('twilio.webhooks.status-callback', ['transfer' => $transfer->id, 'leg' => $leg], false);
    }

    /**
     * Verify Twilio's X-Twilio-Signature (HMAC-SHA1 of the full URL plus
     * the sorted POST parameters, base64-encoded). Without a token there
     * is nothing to validate against, so the request passes — the webhook
     * then only works in demo mode with the null provider.
     */
    public function isValidRequest(Request $request): bool
    {
        $token = TwilioConfig::resolve()['auth_token'];

        if (empty($token)) {
            return true;
        }

        $signature = $request->header('X-Twilio-Signature');

        if (empty($signature)) {
            return false;
        }

        $data = $request->fullUrl();
        $params = $request->request->all();
        ksort($params);

        foreach ($params as $key => $value) {
            $data .= $key.$value;
        }

        $expected = base64_encode(hash_hmac('sha1', $data, $token, true));

        return hash_equals($expected, $signature);
    }
}
