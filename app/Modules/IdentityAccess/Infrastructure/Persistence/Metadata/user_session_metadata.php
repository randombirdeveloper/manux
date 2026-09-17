<?php

declare(strict_types=1);

return [
    'App\\Domain\\Entities\\UserSecuritySession' => [
        "table" => 'user_security_sessions',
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
            'session_hash' => [
                'name' => 'session_hash',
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
                'nullable' => false,
            ],
            'country' => [
                'name' => 'country',
                'type' => 'string',
                'nullable' => true,
            ],
            'city' => [
                'name' => 'city',
                'type' => 'string',
                'nullable' => true,
            ],
            'last_seen_at' => [
                'name' => 'last_seen_at',
                'type' => 'string',
                'nullable' => false,
            ],
            'revoked_at' => [
                'name' => 'revoked_at',
                'type' => 'string',
                'nullable' => true,
            ],
            'created_at' => [
                'name' => 'created_at',
                'type' => 'string',
                'nullable' => false,
            ],
            'device_name' => [
                'name' => 'device_name',
                'type' => 'string',
                'nullable' => true,
            ],
            'location_city' => [
                'name' => 'location_city',
                'type' => 'string',
                'nullable' => true,
            ],
        ],
    ],
    'App\\Domain\\Entities\\UserTwoFactorAuth' => [
        "table" => 'user_two_factor_auth',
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
            'secret' => [
                'name' => 'secret',
                'type' => 'string',
                'nullable' => false,
            ],
            'recovery_codes' => [
                'name' => 'recovery_codes',
                'type' => 'string',
                'nullable' => true,
            ],
            'is_enabled' => [
                'name' => 'is_enabled',
                'type' => 'bool',
                'nullable' => false,
            ],
            'confirmed_at' => [
                'name' => 'confirmed_at',
                'type' => 'string',
                'nullable' => true,
            ],
            'created_at' => [
                'name' => 'created_at',
                'type' => 'string',
                'nullable' => false,
            ],
            'updated_at' => [
                'name' => 'updated_at',
                'type' => 'string',
                'nullable' => false,
            ],
        ],
    ],
];
