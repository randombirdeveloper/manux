<?php

declare(strict_types=1);

return [
    'default' => $_ENV['FILESYSTEM_DRIVER'] ?? 'local',
    'disks' => [
        'local' => [
            'driver' => 'local',
            'root' => \App\Core\Path::storage('uploads'),
        ],
    ],
];

