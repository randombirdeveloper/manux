<?php

declare(strict_types=1);

return [
    'default' => $_ENV['SEARCH_DRIVER'] ?? 'sql',
    'fallback_to_sql' => filter_var($_ENV['SEARCH_FALLBACK_TO_SQL'] ?? false, FILTER_VALIDATE_BOOL),
    'drivers' => [
        'meilisearch' => [
            'host' => $_ENV['MEILISEARCH_HOST'] ?? 'http://meilisearch:7700',
            'key' => $_ENV['MEILISEARCH_KEY'] ?? '',
        ]
    ]
];
