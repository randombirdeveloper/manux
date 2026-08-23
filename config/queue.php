<?php

declare(strict_types=1);

return [
    'default' => $_ENV['QUEUE_DRIVER'] ?? 'redis',
    'connections' => [
        'sync' => [
            'driver' => 'sync',
        ],
        'redis' => [
            'driver' => 'redis',
            'queue' => 'default',
            'retry_after' => 90,
        ]
    ],
    'failed' => [
        'database' => 'mariadb',
        'table' => 'failed_jobs',
    ]
];
