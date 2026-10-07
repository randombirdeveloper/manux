<?php

declare(strict_types=1);

return [
    'legacy_roles' => [
        'super_admin' => [
            'capabilities' => ['system.root', 'system.protected', 'system.admin_access'],
        ],
        'administrator' => [
            'capabilities' => ['system.admin_access', 'system.protected'],
        ],
        'admin' => [
            'capabilities' => ['system.admin_access'],
        ],
        'moderator' => [
            'capabilities' => ['moderation.view', 'moderation.act', 'moderation.review'],
        ],
        'member' => [
            'capabilities' => ['thread.view', 'thread.create', 'post.view', 'post.create'],
        ],
    ],
];
