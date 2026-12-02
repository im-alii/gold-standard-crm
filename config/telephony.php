<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Telephony provider
    |--------------------------------------------------------------------------
    |
    | 'null'  = demo mode only: simulates the transfer legs in the database,
    |           no real voice call is placed. M0 requires a real provider.
    | 'twilio' | 'telnyx' = real provider, needs account + DID + API keys.
    |
    */
    'provider' => env('TELEPHONY_PROVIDER', 'null'),

    'shared_did' => env('TELEPHONY_SHARED_DID', ''),

    'twilio' => [
        'account_sid' => env('TWILIO_ACCOUNT_SID'),
        'auth_token' => env('TWILIO_AUTH_TOKEN'),
        'phone_number' => env('TWILIO_PHONE_NUMBER'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Webhook base URL
    |--------------------------------------------------------------------------
    |
    | Twilio calls back into this app when a call hits the shared DID and
    | when a call leg changes state. It must be a public URL Twilio can
    | reach: set TELEPHONY_WEBHOOK_BASE_URL to the ngrok https URL while
    | demoing from a local machine (e.g. https://abc123.ngrok-free.app),
    | otherwise APP_URL is used. Never hardcode a URL here.
    |
    */
    'webhook_base_url' => env('TELEPHONY_WEBHOOK_BASE_URL', env('APP_URL')),

    'telnyx' => [
        'api_key' => env('TELNYX_API_KEY'),
        'connection_id' => env('TELNYX_CONNECTION_ID'),
    ],

    // OneTimeSecret (one fresh secret per transfer; metadata only is stored).
    // Region pins the API host (eu, us, ca, uk, nz) — the account's region.
    // Values saved in Admin > Settings override these .env values, so
    // swapping accounts (test now, company later) needs no .env edit.
    'onetime_secret' => [
        'username' => env('ONETIMESECRET_USERNAME'),
        'api_token' => env('ONETIMESECRET_API_TOKEN'),
        'ttl_seconds' => env('ONETIMESECRET_TTL', 3600),
        'region' => env('ONETIMESECRET_REGION', 'eu'),
    ],

    'queue' => [
        'capacity_default' => (int) env('QUEUE_CAPACITY_DEFAULT', 2),
        'max_wait_minutes' => (int) env('QUEUE_MAX_WAIT_MINUTES', 5),
    ],
];
