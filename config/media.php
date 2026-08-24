<?php

declare(strict_types=1);

return [
    'driver' => $_ENV['FILESYSTEM_DRIVER'] ?? 'local',
    'max_upload_size_mb' => 10,
    'allowed_extensions' => ['jpg', 'jpeg', 'png', 'gif', 'webp', 'pdf', 'zip'],
    'thumbnails' => [
        'width' => 200,
        'height' => 200,
        'quality' => 85,
    ],
];
