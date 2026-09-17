<?php

declare(strict_types=1);

return [
    'App\\Plugins\\WarningSystemPlugin\\Entities\\UserWarning' => [
        "table" => 'user_warnings',
        "primary_key" => 'id',
        "version" => NULL,
        "soft_delete" => NULL,
        "columns" => [
            'id' => [
                'name' => 'id',
                'type' => 'int',
                'nullable' => true,
            ],
            'user_id' => [
                'name' => 'user_id',
                'type' => 'int',
                'nullable' => false,
            ],
            'moderator_id' => [
                'name' => 'moderator_id',
                'type' => 'int',
                'nullable' => false,
            ],
            'reason_id' => [
                'name' => 'reason_id',
                'type' => 'int',
                'nullable' => true,
            ],
            'custom_reason' => [
                'name' => 'custom_reason',
                'type' => 'string',
                'nullable' => true,
            ],
            'points' => [
                'name' => 'points',
                'type' => 'int',
                'nullable' => false,
            ],
            'expires_at' => [
                'name' => 'expires_at',
                'type' => 'string',
                'nullable' => true,
            ],
            'status' => [
                'name' => 'status',
                'type' => 'string',
                'nullable' => false,
            ],
            'created_at' => [
                'name' => 'created_at',
                'type' => 'string',
                'nullable' => false,
            ],
        ],
    ],
    'App\\Plugins\\WarningSystemPlugin\\Entities\\WarningReason' => [
        "table" => 'warning_reasons',
        "primary_key" => 'id',
        "version" => NULL,
        "soft_delete" => NULL,
        "columns" => [
            'id' => [
                'name' => 'id',
                'type' => 'int',
                'nullable' => true,
            ],
            'title' => [
                'name' => 'title',
                'type' => 'string',
                'nullable' => false,
            ],
            'points' => [
                'name' => 'points',
                'type' => 'int',
                'nullable' => false,
            ],
            'duration_days' => [
                'name' => 'duration_days',
                'type' => 'int',
                'nullable' => false,
            ],
            'is_active' => [
                'name' => 'is_active',
                'type' => 'bool',
                'nullable' => false,
            ],
            'created_at' => [
                'name' => 'created_at',
                'type' => 'string',
                'nullable' => false,
            ],
        ],
    ],
];
