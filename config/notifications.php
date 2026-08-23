<?php

declare(strict_types=1);

return [
    'channels' => [
        'mail' => [
            'host' => $_ENV['MAIL_HOST'] ?? 'mailpit',
            'port' => (int)($_ENV['MAIL_PORT'] ?? 1025),
        ],
        'database' => [
            'table' => 'notifications',
        ],
        'broadcast' => [
            'driver' => 'mercure',
        ]
    ]
];
