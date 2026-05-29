<?php

return [
    'http' => [
        'verify_ssl' => env('AI_HTTP_VERIFY_SSL', true),
        'ca_bundle' => env('AI_HTTP_CA_BUNDLE'),
        'timeout' => env('AI_HTTP_TIMEOUT', 180),
        'connect_timeout' => env('AI_HTTP_CONNECT_TIMEOUT', 15),
    ],
    'jobs' => [
        'stale_after_minutes' => env('AI_JOB_STALE_AFTER_MINUTES', 10),
    ],
];
