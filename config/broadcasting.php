<?php

declare(strict_types=1);

return [
    'default' => $_ENV['BROADCAST_DRIVER'] ?? 'disabled',
    'connections' => [
        'local' => [
            'driver' => 'local',
            'max_events' => (int)($_ENV['BROADCAST_LOCAL_MAX_EVENTS'] ?? 150),
            'ttl_seconds' => (int)($_ENV['BROADCAST_LOCAL_TTL'] ?? 300),
        ],
        'disabled' => [
            'driver' => 'disabled',
        ],
    ],
];
