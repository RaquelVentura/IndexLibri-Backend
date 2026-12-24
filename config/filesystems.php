<?php

return [
    'disks' => [
        // Portadas de los libros, en MinIO
        'covers' => [
            'driver' => 's3',
            'key' => env('MINIO_USER', 'indexlibri'),
            'secret' => env('MINIO_PASSWORD'),
            'region' => 'us-east-1',
            'bucket' => 'portadas',
            'endpoint' => env('MINIO_ENDPOINT', 'http://127.0.0.1:9100'),
            // Dirección que usa el navegador
            'url' => env('MINIO_PUBLIC_URL', 'http://localhost:9100').'/portadas',
            'use_path_style_endpoint' => true,
            'throw' => true,
        ],
    ],
];
