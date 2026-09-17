<?php

declare(strict_types=1);

return [
    'default' => $_ENV['LOG_CHANNEL'] ?? 'file',
    'channels' => [
        'file' => [
            'path' => \App\Core\Path::storage('logs/app.log'),
            'level' => $_ENV['LOG_LEVEL'] ?? 'debug',
        ]
    ]
];
