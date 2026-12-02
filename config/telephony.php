<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Telephony provider
    |--------------------------------------------------------------------------
    |
    | 'null'     = demo mode only: simulates the transfer legs in the
    |              database, no real voice call is placed. M0 requires a
    |              real provider.
    | 'vicidial' = live VICIdial dialer: warm transfers run through the
    |              VICIdial Agent API (transfer_conference, LOCAL_CLOSER)
    |              and live status is polled via agent_stats. A value
    |              saved in Admin > Settings wins over this .env value.
    |
    */
    'provider' => env('TELEPHONY_PROVIDER', 'null'),

    /*
    |--------------------------------------------------------------------------
    | VICIdial
    |--------------------------------------------------------------------------
    |
    | base_url: public URL of the VICIdial server (no trailing slash).
    | api_user / api_pass: a VICIdial user with API access (user_level
    | 8+, and the transfer_conference, external_hangup, agent_stats and
    | version functions allowed; restrict it by IP in VICIdial).
    | closer_ingroup: the in-group the live call is transferred to
    | (LOCAL_CLOSER); the closer is reached by phone (AGENTDIRECT).
    | no_answer_timeout_seconds: a ringing transfer older than this is
    | failed by the queue poller so the queue can move on.
    |
    */
    'vicidial' => [
        'base_url' => env('VICIDIAL_BASE_URL'),
        'api_user' => env('VICIDIAL_API_USER'),
        'api_pass' => env('VICIDIAL_API_PASS'),
        'closer_ingroup' => env('VICIDIAL_CLOSER_INGROUP', 'CLOSERS'),
        'no_answer_timeout_seconds' => (int) env('VICIDIAL_NO_ANSWER_TIMEOUT_SECONDS', 90),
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
