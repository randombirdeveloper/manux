<?php

declare(strict_types=1);

return [
    'default' => $_ENV['BROADCAST_DRIVER'] ?? 'disabled',
    'connections' => [
        'disabled' => [
            'driver' => 'disabled',
        ],
    ],
];

