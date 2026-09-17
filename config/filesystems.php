<?php

declare(strict_types=1);

return [
    'default' => $_ENV['FILESYSTEM_DRIVER'] ?? 'local',
    'disks' => [
        'local' => [
            'driver' => 'local',
            'root' => \App\Core\Path::storage('uploads'),
        ],
        's3' => [
            'driver' => 's3',
            'key' => $_ENV['AWS_ACCESS_KEY_ID'] ?? '',
            'secret' => $_ENV['AWS_SECRET_ACCESS_KEY'] ?? '',
            'region' => $_ENV['AWS_DEFAULT_REGION'] ?? 'us-east-1',
            'bucket' => $_ENV['AWS_BUCKET'] ?? '',
            'endpoint' => $_ENV['AWS_ENDPOINT'] ?? null,
            'allow_insecure' => filter_var($_ENV['AWS_ALLOW_INSECURE'] ?? false, FILTER_VALIDATE_BOOL),
        ]
    ]
];
