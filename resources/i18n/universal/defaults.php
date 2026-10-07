<?php

declare(strict_types=1);

return [
    'pagination' => [
        'default_per_page' => 20,
        'max_per_page' => 100,
        'threads_per_page' => 25,
        'posts_per_page' => 15,
    ],
    'datetime' => [
        'default_timezone' => 'UTC',
        'default_date_format' => 'Y-m-d',
        'default_time_format' => 'H:i:s',
        'default_datetime_format' => 'Y-m-d H:i:s',
    ],
    'capabilities' => [
        'root' => 'system.root',
        'protected' => 'system.protected',
        'admin_access' => 'system.admin_access',
        'moderate_all' => 'system.moderate_all',
    ],
];
