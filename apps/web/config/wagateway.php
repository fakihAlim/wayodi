<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Mode SaaS & Registrasi Publik
    |--------------------------------------------------------------------------
    | Pada Fase 1 (pemakaian pribadi), biarkan false agar orang luar tidak bisa
    | mendaftar sendiri. Saat masuk Fase 2 (komersialisasi SaaS), ubah ke true.
    */
    'registration_enabled' => env('SAAS_REGISTRATION_ENABLED', false),

    /*
    |--------------------------------------------------------------------------
    | Konfigurasi Default Nomor & Penyimpanan Media
    |--------------------------------------------------------------------------
    */
    'default_country_code' => env('WA_DEFAULT_COUNTRY_CODE', '62'),
    'media_retention_days' => (int) env('WA_MEDIA_RETENTION_DAYS', 7),
    'max_upload_kb' => (int) env('WA_MAX_UPLOAD_KB', 16384), // 16 MB

    /*
    |--------------------------------------------------------------------------
    | Default Local Go WhatsApp Engine Node (Fase 1)
    |--------------------------------------------------------------------------
    */
    'default_node' => [
        'code' => env('WA_NODE_ID', 'local-node-1'),
        'name' => env('WA_NODE_NAME', 'Primary CloudPanel Node'),
        'base_url' => env('WA_ENGINE_URL', 'http://127.0.0.1:8081'),
        'secret' => env('WA_INTERNAL_SECRET', 'change-me-internal-secret'),
        'max_sessions' => (int) env('WA_NODE_MAX_SESSIONS', 250),
    ],

    /*
    |--------------------------------------------------------------------------
    | Akun Pemilik Default (Seeder Awal)
    |--------------------------------------------------------------------------
    */
    'owner' => [
        'name' => env('WA_OWNER_NAME', 'Administrator'),
        'email' => env('WA_OWNER_EMAIL', 'admin@example.com'),
        'password' => env('WA_OWNER_PASSWORD', 'ChangeMe123!'),
    ],
];
