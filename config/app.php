<?php

return [
    'name' => env('APP_NAME', 'روان‌شناسی آنلاین'),
    'env' => env('APP_ENV', 'production'),
    'debug' => (bool) env('APP_DEBUG', false),
    'url' => env('APP_URL', 'http://localhost'),
    'timezone' => env('APP_TIMEZONE', 'Asia/Tehran'),
    'locale' => env('APP_LOCALE', 'fa'),
    'fallback_locale' => env('APP_FALLBACK_LOCALE', 'fa'),
    'faker_locale' => env('APP_FAKER_LOCALE', 'fa_IR'),
    // Clinical access stays disabled until the center approves the consent and
    // assignment policy described in docs/PANEL_MOSHAVER_SPEC.md.
    'clinical_case_access_enabled' => env('CLINICAL_CASE_ACCESS_ENABLED', false),
    'cipher' => 'AES-256-CBC',
    'key' => env('APP_KEY'),
    'previous_keys' => array_filter(explode(',', env('APP_PREVIOUS_KEYS', ''))),
    'maintenance' => ['driver' => env('APP_MAINTENANCE_DRIVER', 'file'), 'store' => env('APP_MAINTENANCE_STORE', 'database')],
];
