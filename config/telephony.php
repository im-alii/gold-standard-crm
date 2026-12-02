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
        'sid' => env('TWILIO_SID'),
        'token' => env('TWILIO_AUTH_TOKEN'),
        'from' => env('TWILIO_FROM'),
    ],

    'telnyx' => [
        'api_key' => env('TELNYX_API_KEY'),
        'connection_id' => env('TELNYX_CONNECTION_ID'),
    ],

    // OneTimeSecret (one fresh secret per transfer; metadata only is stored).
    // Region pins the API host (eu, us, ca, uk, nz) — the account's region.
    // Swapping accounts later (test account now, company account later) is
    // only a .env change: username + api_token (+ region, if different).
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
