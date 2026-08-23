<?php

declare(strict_types=1);

return [
    'prefix' => 'api/v1',
    'rate_limit' => 60, // requests per minute
    'deprecation' => [
        'v1' => [
            'deprecated' => false,
            'sunset_date' => null,
        ]
    ]
];
