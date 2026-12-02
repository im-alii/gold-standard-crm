<?php

namespace App\Services\Telephony;

use App\Models\OwnerSetting;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;

class VicidialConfig
{
    public static ?string $lastError = null;

    public const PROVIDERS = ['null', 'vicidial'];

    /**
     * Effective VICIdial settings: a value saved in Admin > Settings
     * wins; otherwise the .env / config value is used. Same pattern as
     * OneTimeSecretConfig, so swapping servers needs no code change.
     * An empty saved value counts as unset (falls back to .env).
     *
     * @return array{base_url: ?string, api_user: ?string, api_pass: ?string, closer_ingroup: ?string}
     */
    public static function resolve(): array
    {
        $config = config('telephony.vicidial') ?? [];

        return [
            'base_url' => OwnerSetting::get('vicidial.base_url') ?: ($config['base_url'] ?? null),
            'api_user' => OwnerSetting::get('vicidial.api_user') ?: ($config['api_user'] ?? null),
            'api_pass' => OwnerSetting::get('vicidial.api_pass') ?: ($config['api_pass'] ?? null),
            'closer_ingroup' => OwnerSetting::get('vicidial.closer_ingroup') ?: ($config['closer_ingroup'] ?? null),
        ];
    }

    /** Effective provider: a value saved in Settings wins, else .env. */
    public static function provider(): string
    {
        $saved = OwnerSetting::get('telephony_provider');

        if (in_array($saved, self::PROVIDERS, true)) {
            return $saved;
        }

        $configured = (string) config('telephony.provider', 'null');

        return in_array($configured, self::PROVIDERS, true) ? $configured : 'null';
    }

    public static function isConfigured(): bool
    {
        $resolved = static::resolve();

        return ! empty($resolved['base_url']) && ! empty($resolved['api_user']) && ! empty($resolved['api_pass']);
    }

    /** Public VICIdial server URL without a trailing slash. */
    public static function baseUrl(): string
    {
        return rtrim((string) static::resolve()['base_url'], '/');
    }

    /** Agent API endpoint (live agent sessions): {server}/agc/api.php */
    public static function agentApiUrl(): string
    {
        return static::baseUrl().'/agc/api.php';
    }

    /** Non-Agent API endpoint (backend automation): {server}/vicidial/non_agent_api.php */
    public static function nonAgentApiUrl(): string
    {
        return static::baseUrl().'/vicidial/non_agent_api.php';
    }

    /**
     * Prove the server + API user work: the Non-Agent API version
     * function. A network failure returns false instead of throwing,
     * like OneTimeSecretConfig. No call is placed.
     */
    public static function testConnection(): bool
    {
        static::$lastError = null;

        $resolved = static::resolve();

        if (empty($resolved['base_url']) || empty($resolved['api_user']) || empty($resolved['api_pass'])) {
            return false;
        }

        try {
            $response = Http::get(static::nonAgentApiUrl(), [
                'source' => 'gold-standard-crm',
                'user' => $resolved['api_user'],
                'pass' => $resolved['api_pass'],
                'function' => 'version',
            ]);

            return $response->successful() && str_contains($response->body(), 'VERSION:');
        } catch (ConnectionException $exception) {
            static::$lastError = $exception->getMessage();

            return false;
        }
    }
}
