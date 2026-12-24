<?php

return [
    'name' => env('APP_NAME', 'IndexLibri'),
    'env' => env('APP_ENV', 'production'),
    'debug' => (bool) env('APP_DEBUG', false),
    'url' => env('APP_URL', 'http://localhost'),
    'timezone' => 'America/El_Salvador',
    'locale' => 'es',
    'fallback_locale' => 'es',
    'faker_locale' => 'es_ES',
    'cipher' => 'AES-256-CBC',
    'key' => env('APP_KEY'),
    'admin_email' => env('ADMIN_EMAIL', 'admin@indexlibri.test'),
    'admin_password' => env('ADMIN_PASSWORD'),
    'maintenance' => [
        'driver' => 'file',
    ],
];
