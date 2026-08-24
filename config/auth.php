<?php

declare(strict_types=1);

return [
    'defaults' => [
        'guard' => 'jwt',
        'passwords' => 'users',
    ],
    'guards' => [
        'jwt' => [
            'driver' => 'jwt',
            'algo' => 'HS256',
            'ttl' => 86400,
        ],
        'session' => [
            'driver' => 'session',
        ],
    ],
    'passwords' => [
        'users' => [
            'expire' => 60,
            'throttle' => 60,
        ],
    ],
];
