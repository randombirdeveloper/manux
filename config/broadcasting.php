<?php

declare(strict_types=1);

return [
    'default' => $_ENV['BROADCAST_DRIVER'] ?? 'mercure',
    'connections' => [
        'mercure' => [
            'url' => $_ENV['MERCURE_URL'] ?? 'http://mercure/.well-known/mercure',
            'public_url' => $_ENV['MERCURE_PUBLIC_URL'] ?? 'http://localhost:3000/.well-known/mercure',
            'secret' => $_ENV['MERCURE_JWT_SECRET'] ?? '',
        ]
    ]
];
