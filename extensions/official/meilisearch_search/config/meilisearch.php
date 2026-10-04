<?php

declare(strict_types=1);

return [
    'host' => $_ENV['MEILISEARCH_HOST'] ?? 'http://127.0.0.1:7700',
    'key' => $_ENV['MEILISEARCH_KEY'] ?? '',
    'timeout' => 2.0,
    'fallback_to_sql' => filter_var($_ENV['SEARCH_FALLBACK_TO_SQL'] ?? true, FILTER_VALIDATE_BOOL),
];
