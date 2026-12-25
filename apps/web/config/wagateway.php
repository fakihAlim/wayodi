<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Mode SaaS & Registrasi Publik
    |--------------------------------------------------------------------------
    | Pada Fase 1 (pemakaian pribadi), biarkan false agar orang luar tidak bisa
    | mendaftar sendiri. Saat masuk Fase 2 (komersialisasi SaaS), ubah ke true.
    */
    'registration_enabled' => env('SAAS_REGISTRATION_ENABLED', true),
    'require_admin_approval' => (bool) env('SAAS_REQUIRE_ADMIN_APPROVAL', true),
    'watermark_text' => env('WA_WATERMARK_TEXT', 'Send by wa.yodi.my.id'),

    /*
    |--------------------------------------------------------------------------
    | Konfigurasi Default Nomor & Penyimpanan Media
    |--------------------------------------------------------------------------
    */
    'default_country_code' => env('WA_DEFAULT_COUNTRY_CODE', '62'),
    'display_timezone' => env('WA_DISPLAY_TIMEZONE', 'Asia/Jakarta'),
    'media_retention_days' => (int) env('WA_MEDIA_RETENTION_DAYS', 0), // 0 = simpan permanen
    'max_upload_kb' => (int) env('WA_MAX_UPLOAD_KB', 16384), // 16 MB
    'disk_alert_percent' => (int) env('WA_DISK_ALERT_PERCENT', 80),
    'use_x_accel_redirect' => (bool) env('WA_USE_X_ACCEL_REDIRECT', false),
    'x_accel_prefix' => env('WA_X_ACCEL_PREFIX', '/protected-media'),
    'allow_private_webhooks' => (bool) env('WA_ALLOW_PRIVATE_WEBHOOKS', false),
    'enforce_plan_features' => (bool) env('WA_ENFORCE_PLAN_FEATURES', true),
    'opt_out_keywords' => ['stop', 'unsub', 'unsubscribe', 'berhenti', 'batal promo'],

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
    | Payment Gateway: Xendit (Fase 2 SaaS)
    |--------------------------------------------------------------------------
    */
    'xendit' => [
        'secret_key' => env('XENDIT_SECRET_KEY', ''),
        'webhook_token' => env('XENDIT_WEBHOOK_TOKEN', ''),
        'base_url' => env('XENDIT_BASE_URL', 'https://api.xendit.co'),
        'invoice_duration' => (int) env('XENDIT_INVOICE_DURATION', 86400),
        'currency' => env('XENDIT_CURRENCY', 'IDR'),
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
