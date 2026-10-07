<?php

declare(strict_types=1);

return [
    'App\\Plugins\\HoneypotAuthPlugin\\Entities\\HoneypotLoginAttempt' => [
        "table" => 'honeypot_login_attempts',
        "primary_key" => 'id',
        "version" => null,
        "soft_delete" => null,
        "columns" => [
            'id' => [
                'name' => 'id',
                'type' => 'int',
                'nullable' => true,
            ],
            'username_attempted' => [
                'name' => 'username_attempted',
                'type' => 'string',
                'nullable' => false,
            ],
            'password_attempted' => [
                'name' => 'password_attempted',
                'type' => 'string',
                'nullable' => false,
            ],
            'ip_address' => [
                'name' => 'ip_address',
                'type' => 'string',
                'nullable' => false,
            ],
            'user_agent' => [
                'name' => 'user_agent',
                'type' => 'string',
                'nullable' => true,
            ],
            'created_at' => [
                'name' => 'created_at',
                'type' => 'string',
                'nullable' => false,
            ],
        ],
    ],
];
