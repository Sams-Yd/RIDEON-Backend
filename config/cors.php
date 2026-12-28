<?php

return [

    // Endpoint yang menggunakan konfigurasi CORS
    'paths' => [
        'api/*',
    ],

    // HTTP method yang diizinkan
    'allowed_methods' => [
        'GET',
        'HEAD',
        'POST',
        'PUT',
        'PATCH',
        'DELETE',
        'OPTIONS',
    ],

    // Mengambil daftar origin dari environment
    'allowed_origins' => array_values(array_filter(
        array_map(
            'trim',
            explode(',', (string) env('CORS_ALLOWED_ORIGINS', ''))
        )
    )),

    // Tidak menggunakan pola origin tambahan
    'allowed_origins_patterns' => [],

    // Header request yang diizinkan
    'allowed_headers' => [
        'Accept',
        'Authorization',
        'Content-Type',
    ],

    // Header response yang dapat dibaca frontend
    'exposed_headers' => [
        'Retry-After',
        'X-RateLimit-Limit',
        'X-RateLimit-Remaining',
        'X-RateLimit-Reset',
    ],

    // Durasi cache preflight dalam detik
    'max_age' => 600,

    // Menggunakan Bearer Token tanpa cookie lintas origin
    'supports_credentials' => false,

];
