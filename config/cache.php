<?php

declare(strict_types=1);

return [
    'default' => $_ENV['CACHE_DRIVER'] ?? 'redis',
    'stores' => [
        'redis' => [
            'driver' => 'redis',
            'host' => $_ENV['REDIS_HOST'] ?? 'redis',
            'port' => (int)($_ENV['REDIS_PORT'] ?? 6379),
            'password' => $_ENV['REDIS_PASSWORD'] ?? null,
            'database' => 0,
        ],
        'file' => [
            'driver' => 'file',
            'path' => \App\Core\Path::storage('cache'),
        ]
    ]
];
