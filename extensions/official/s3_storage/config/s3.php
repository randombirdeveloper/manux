<?php

declare(strict_types=1);

return [
    'driver' => 's3',
    'endpoint' => $_ENV['S3_ENDPOINT'] ?? 'http://127.0.0.1:9000',
    'bucket' => $_ENV['S3_BUCKET'] ?? 'manux-uploads',
    'key' => $_ENV['S3_KEY'] ?? '',
    'secret' => $_ENV['S3_SECRET'] ?? '',
    'region' => $_ENV['S3_REGION'] ?? 'us-east-1',
    'allow_insecure' => filter_var($_ENV['S3_ALLOW_INSECURE'] ?? false, FILTER_VALIDATE_BOOL),
];
