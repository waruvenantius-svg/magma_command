<?php

return [

    'magma' => [
        'app_id' => env('MAGMA_APP_ID'),
        'secret_key' => env('MAGMA_SECRET_KEY'),
        'api_base_url' => env('MAGMA_API_BASE_URL', 'https://vsi.esdm.go.id/data/api'),
        'poll_interval_seconds' => env('MAGMA_POLL_INTERVAL_SECONDS', 60),
        'verify_ssl' => env('MAGMA_VERIFY_SSL', true),
        // Daftar "host:port:ip" dipisah koma untuk melewati resolver cURL yang
        // bermasalah pada sebagian jaringan (mis. fcm.googleapis.com:443:216.239.36.57).
        'curl_resolve' => env('MAGMA_CURL_RESOLVE', ''),
    ],

    'vapid' => [
        'public_key' => env('VAPID_PUBLIC_KEY'),
        'private_key' => env('VAPID_PRIVATE_KEY'),
        'subject' => env('VAPID_SUBJECT', 'mailto:admin@example.com'),
    ],

];
