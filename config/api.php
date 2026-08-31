<?php

declare(strict_types=1);

return [
    'prefix' => 'api/v1',
    'rate_limit' => 60, 
    'deprecation' => [
        'v1' => [
            'deprecated' => false,
            'sunset_date' => null,
        ]
    ],
    'v2' => [
        'version' => 'v2.0.0-beta',
    ],
];
