<?php

declare(strict_types=1);

return [
    'allowed_jobs' => \App\Queue\AllowedJobRegistry::resolveAllowedJobs(),
    'default' => $_ENV['QUEUE_DRIVER'] ?? 'file',
    'connections' => [
        'sync' => [
            'driver' => 'sync',
        ],
        'file' => [
            'driver' => 'file',
            'path' => \App\Core\Path::storage('queue'),
        ],
    ],
    'failed' => [
        'table' => 'failed_jobs',
    ],
];
