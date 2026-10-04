<?php

declare(strict_types=1);

return [
    'default' => $_ENV['CACHE_DRIVER'] ?? 'file',
    'stores' => [
        'file' => [
            'driver' => 'file',
            'path' => \App\Core\Path::storage('cache'),
        ],
        'array' => [
            'driver' => 'array',
        ],
    ],
];

