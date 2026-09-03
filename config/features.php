<?php

declare(strict_types=1);

return [
    'graphql' => [
        'enabled' => filter_var($_ENV['FEATURE_GRAPHQL_ENABLED'] ?? false, FILTER_VALIDATE_BOOL),
        'driver' => (string)($_ENV['FEATURE_GRAPHQL_DRIVER'] ?? 'custom'),
    ],
    'theme_marketplace' => [
        'enabled' => filter_var($_ENV['FEATURE_THEME_MARKETPLACE_ENABLED'] ?? false, FILTER_VALIDATE_BOOL),
        'driver' => (string)($_ENV['FEATURE_THEME_MARKETPLACE_DRIVER'] ?? 'remote'),
    ],
    'theme_licensing' => [
        'enabled' => filter_var($_ENV['FEATURE_THEME_LICENSING_ENABLED'] ?? false, FILTER_VALIDATE_BOOL),
        'driver' => (string)($_ENV['FEATURE_THEME_LICENSING_DRIVER'] ?? 'disabled'),
    ],
    'realtime' => [
        'enabled' => filter_var($_ENV['FEATURE_REALTIME_ENABLED'] ?? true, FILTER_VALIDATE_BOOL),
        'driver' => (string)($_ENV['FEATURE_REALTIME_DRIVER'] ?? 'mercure'),
    ],
    's3_storage' => [
        'enabled' => filter_var($_ENV['FEATURE_S3_STORAGE_ENABLED'] ?? false, FILTER_VALIDATE_BOOL),
        'driver' => (string)($_ENV['FEATURE_S3_STORAGE_DRIVER'] ?? 'local'),
    ],
    'reactions' => [
        'enabled' => filter_var($_ENV['FEATURE_REACTIONS_ENABLED'] ?? true, FILTER_VALIDATE_BOOL),
        'driver' => (string)($_ENV['FEATURE_REACTIONS_DRIVER'] ?? 'database'),
    ],
];
