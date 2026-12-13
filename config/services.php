<?php

return [

    'magma' => [
        'app_id' => env('MAGMA_APP_ID'),
        'secret_key' => env('MAGMA_SECRET_KEY'),
        'api_base_url' => env('MAGMA_API_BASE_URL', 'https://vsi.esdm.go.id/data/api'),
        'poll_interval_seconds' => env('MAGMA_POLL_INTERVAL_SECONDS', 60),
        'verify_ssl' => env('MAGMA_VERIFY_SSL', true),
        // Identitas klien yang jelas. WAF di sisi penyedia menolak permintaan
        // tanpa identitas; ini bukan penyamaran, melainkan pengenalan aplikasi.
        'user_agent' => env('MAGMA_USER_AGENT', 'MAGMACommand/1.0 (Hackathon PVMBG 2026)'),
        // Daftar "host:port:ip" dipisah koma untuk melewati resolver cURL yang
        // bermasalah pada sebagian jaringan (mis. fcm.googleapis.com:443:216.239.36.57).
        'curl_resolve' => env('MAGMA_CURL_RESOLVE', ''),
    ],

    'vapid' => [
        'public_key' => env('VAPID_PUBLIC_KEY'),
        'private_key' => env('VAPID_PRIVATE_KEY'),
        'subject' => env('VAPID_SUBJECT', 'mailto:admin@example.com'),
    ],

    'aplikasi' => [
        // Gunung yang menjadi fokus halaman beranda. Daftar nasional tetap
        // dimuat seluruhnya untuk pencarian gunung terdekat.
        'gunung_utama' => env('MAGMA_GUNUNG_UTAMA', 'INERIE001'),
    ],

];
