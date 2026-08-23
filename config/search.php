<?php

declare(strict_types=1);

return [
    'default' => $_ENV['SEARCH_DRIVER'] ?? 'meilisearch',
    'drivers' => [
        'meilisearch' => [
            'host' => $_ENV['MEILISEARCH_HOST'] ?? 'http://meilisearch:7700',
            'key' => $_ENV['MEILISEARCH_KEY'] ?? 'masterKey123',
        ]
    ]
];
