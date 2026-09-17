<?php

declare(strict_types=1);

return [
    'lock_path' => \App\Core\Path::storage('schedule.lock'),
    'tasks' => [
        'backup' => [
            'enabled' => filter_var($_ENV['SCHEDULE_BACKUP_ENABLED'] ?? true, FILTER_VALIDATE_BOOL),
        ],
        'sitemap' => [
            'enabled' => filter_var($_ENV['SCHEDULE_SITEMAP_ENABLED'] ?? true, FILTER_VALIDATE_BOOL),
        ],
        'sessions' => [
            'enabled' => filter_var($_ENV['SCHEDULE_SESSIONS_CLEANUP_ENABLED'] ?? true, FILTER_VALIDATE_BOOL),
            'lifetime_days' => 30,
        ],
        'outbox' => [
            'enabled' => filter_var($_ENV['SCHEDULE_OUTBOX_CLEANUP_ENABLED'] ?? true, FILTER_VALIDATE_BOOL),
        ],
        'digest' => [
            'enabled' => filter_var($_ENV['SCHEDULE_DIGEST_ENABLED'] ?? true, FILTER_VALIDATE_BOOL),
        ],
    ],
];
