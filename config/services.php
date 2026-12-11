<?php

return [

    'magma' => [
        'app_id' => env('MAGMA_APP_ID'),
        'secret_key' => env('MAGMA_SECRET_KEY'),
        'api_base_url' => env('MAGMA_API_BASE_URL', 'https://magma.esdm.go.id/api'),
        'poll_interval_seconds' => env('MAGMA_POLL_INTERVAL_SECONDS', 60),
    ],

    'vapid' => [
        'public_key' => env('VAPID_PUBLIC_KEY'),
        'private_key' => env('VAPID_PRIVATE_KEY'),
        'subject' => env('VAPID_SUBJECT', 'mailto:admin@example.com'),
    ],

];
