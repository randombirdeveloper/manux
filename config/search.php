<?php

declare(strict_types=1);

return [
    'default' => $_ENV['SEARCH_DRIVER'] ?? 'sql',
    'fallback_to_sql' => filter_var($_ENV['SEARCH_FALLBACK_TO_SQL'] ?? true, FILTER_VALIDATE_BOOL),
    'drivers' => [
        'sql' => [
            'driver' => 'sql',
        ],
    ],
];

