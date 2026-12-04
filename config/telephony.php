<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Telephony provider
    |--------------------------------------------------------------------------
    |
    | 'null'     = demo mode only: simulates the transfer legs in the
    |              database, no real voice call is placed. M0 requires a
    |              real provider (to be decided).
    |
    */
    'provider' => env('TELEPHONY_PROVIDER', 'null'),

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
