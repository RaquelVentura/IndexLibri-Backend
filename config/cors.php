<?php

$frontend = env('FRONTEND_URL', 'http://localhost:5173');

return [
    'paths' => ['api/*', 'sanctum/csrf-cookie'],
    'allowed_methods' => ['*'],
    // El navegador trata localhost y 127.0.0.1 como sitios distintos
    'allowed_origins' => array_values(array_unique([
        $frontend,
        str_replace('//localhost', '//127.0.0.1', $frontend),
    ])),
    'allowed_origins_patterns' => [],
    'allowed_headers' => ['*'],
    'exposed_headers' => [],
    'max_age' => 0,
    'supports_credentials' => true,
];
