<?php

declare(strict_types=1);

return [
    'driver' => $_ENV['FILESYSTEM_DRIVER'] ?? 'local',
    'max_upload_size_mb' => 5,
    'max_per_post' => 10,
    'allowed_extensions' => ['jpg', 'jpeg', 'png', 'gif', 'webp', 'avif', 'pdf', 'zip', 'txt'],
    'storage_path' => \App\Core\Path::storage('attachments'),
    'thumbnails_path' => \App\Core\Path::storage('attachments/thumbnails'),
    'temp_path' => \App\Core\Path::storage('attachments/temp'),
    'url_prefix' => '/attachments',
    'thumbnails' => [
        'sizes' => [320, 640, 1280],
        'default_width' => 640,
        'quality' => 85,
        'formats' => ['webp', 'avif'],
    ],
    'cdn' => [
        'enabled' => \App\Core\Env::bool('CDN_ENABLED', false),
        'url' => rtrim((string)($_ENV['CDN_URL'] ?? ''), '/'),
        'provider' => (string)($_ENV['CDN_PROVIDER'] ?? 'local'),
    ],
];
