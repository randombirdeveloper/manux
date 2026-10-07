<?php

declare(strict_types=1);

return [
    'App\\Domain\\Entities\\FirewallBan' => [
        "table" => 'firewall_bans',
        "primary_key" => 'id',
        "version" => null,
        "soft_delete" => null,
        "columns" => [
            'id' => [
                'name' => 'id',
                'type' => 'int',
                'nullable' => true,
            ],
            'ip_address' => [
                'name' => 'ip_address',
                'type' => 'string',
                'nullable' => false,
            ],
            'reason' => [
                'name' => 'reason',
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
    'App\\Domain\\Entities\\OAuthIdentity' => [
        "table" => 'oauth_identities',
        "primary_key" => 'id',
        "version" => null,
        "soft_delete" => null,
        "columns" => [
            'id' => [
                'name' => 'id',
                'type' => 'int',
                'nullable' => true,
            ],
            'user_id' => [
                'name' => 'user_id',
                'type' => 'integer',
                'nullable' => false,
            ],
            'provider' => [
                'name' => 'provider',
                'type' => 'string',
                'nullable' => false,
            ],
            'provider_user_id' => [
                'name' => 'provider_user_id',
                'type' => 'string',
                'nullable' => false,
            ],
            'email' => [
                'name' => 'email',
                'type' => 'string',
                'nullable' => false,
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
    'App\\Domain\\Entities\\PasswordReset' => [
        "table" => 'password_resets',
        "primary_key" => null,
        "version" => null,
        "soft_delete" => null,
        "columns" => [
            'email' => [
                'name' => 'email',
                'type' => 'string',
                'nullable' => false,
            ],
            'token' => [
                'name' => 'token',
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
    'App\\Domain\\Entities\\Permission' => [
        "table" => 'permissions',
        "primary_key" => 'id',
        "version" => null,
        "soft_delete" => null,
        "columns" => [
            'id' => [
                'name' => 'id',
                'type' => 'int',
                'nullable' => true,
            ],
            'name' => [
                'name' => 'name',
                'type' => 'string',
                'nullable' => false,
            ],
            'slug' => [
                'name' => 'slug',
                'type' => 'string',
                'nullable' => false,
            ],
            'description' => [
                'name' => 'description',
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
    'App\\Domain\\Entities\\PersonalAccessTokenEntity' => [
        "table" => 'personal_access_tokens',
        "primary_key" => 'id',
        "version" => null,
        "soft_delete" => null,
        "columns" => [
            'id' => [
                'name' => 'id',
                'type' => 'int',
                'nullable' => true,
            ],
            'user_id' => [
                'name' => 'user_id',
                'type' => 'integer',
                'nullable' => false,
            ],
            'name' => [
                'name' => 'name',
                'type' => 'string',
                'nullable' => false,
            ],
            'token_hash' => [
                'name' => 'token_hash',
                'type' => 'string',
                'nullable' => false,
            ],
            'abilities_json' => [
                'name' => 'abilities_json',
                'type' => 'string',
                'nullable' => false,
            ],
            'last_used_at' => [
                'name' => 'last_used_at',
                'type' => 'string',
                'nullable' => true,
            ],
            'expires_at' => [
                'name' => 'expires_at',
                'type' => 'string',
                'nullable' => true,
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
        ],
    ],
    'App\\Domain\\Entities\\Role' => [
        "table" => 'roles',
        "primary_key" => 'id',
        "version" => null,
        "soft_delete" => null,
        "columns" => [
            'id' => [
                'name' => 'id',
                'type' => 'int',
                'nullable' => true,
            ],
            'name' => [
                'name' => 'name',
                'type' => 'string',
                'nullable' => false,
            ],
            'slug' => [
                'name' => 'slug',
                'type' => 'string',
                'nullable' => false,
            ],
            'code' => [
                'name' => 'code',
                'type' => 'string',
                'nullable' => true,
            ],
            'description' => [
                'name' => 'description',
                'type' => 'string',
                'nullable' => true,
            ],
            'is_system' => [
                'name' => 'is_system',
                'type' => 'boolean',
                'nullable' => false,
            ],
            'is_default' => [
                'name' => 'is_default',
                'type' => 'boolean',
                'nullable' => false,
            ],
            'badge' => [
                'name' => 'badge',
                'type' => 'string',
                'nullable' => true,
            ],
            'max_dm_messages' => [
                'name' => 'max_dm_messages',
                'type' => 'int',
                'nullable' => false,
            ],
            'max_dm_conversations' => [
                'name' => 'max_dm_conversations',
                'type' => 'int',
                'nullable' => false,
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
    'App\\Domain\\Entities\\RolePermission' => [
        "table" => 'role_permissions',
        "primary_key" => 'id',
        "version" => null,
        "soft_delete" => null,
        "columns" => [
            'id' => [
                'name' => 'id',
                'type' => 'int',
                'nullable' => true,
            ],
            'role_id' => [
                'name' => 'role_id',
                'type' => 'integer',
                'nullable' => false,
            ],
            'permission_id' => [
                'name' => 'permission_id',
                'type' => 'integer',
                'nullable' => false,
            ],
        ],
    ],
    'App\\Domain\\Entities\\SecurityLoginAttempt' => [
        "table" => 'security_login_attempts',
        "primary_key" => 'id',
        "version" => null,
        "soft_delete" => null,
        "columns" => [
            'id' => [
                'name' => 'id',
                'type' => 'int',
                'nullable' => true,
            ],
            'email_hash' => [
                'name' => 'email_hash',
                'type' => 'string',
                'nullable' => false,
            ],
            'ip_address' => [
                'name' => 'ip_address',
                'type' => 'string',
                'nullable' => false,
            ],
            'user_id' => [
                'name' => 'user_id',
                'type' => 'int',
                'nullable' => true,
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
            'was_successful' => [
                'name' => 'was_successful',
                'type' => 'int',
                'nullable' => false,
            ],
            'created_at' => [
                'name' => 'created_at',
                'type' => 'string',
                'nullable' => false,
            ],
        ],
    ],
    'App\\Domain\\Entities\\TwoFactorRecoveryCode' => [
        "table" => 'two_factor_recovery_codes',
        "primary_key" => 'id',
        "version" => null,
        "soft_delete" => null,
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
            'code_hash' => [
                'name' => 'code_hash',
                'type' => 'string',
                'nullable' => false,
            ],
            'used_at' => [
                'name' => 'used_at',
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
    'App\\Domain\\Entities\\RoleTranslation' => [
        "table" => 'role_translations',
        "primary_key" => 'id',
        "version" => null,
        "soft_delete" => null,
        "columns" => [
            'id' => [
                'name' => 'id',
                'type' => 'int',
                'nullable' => true,
            ],
            'role_id' => [
                'name' => 'role_id',
                'type' => 'int',
                'nullable' => false,
            ],
            'locale' => [
                'name' => 'locale',
                'type' => 'string',
                'nullable' => false,
            ],
            'name' => [
                'name' => 'name',
                'type' => 'string',
                'nullable' => false,
            ],
            'description' => [
                'name' => 'description',
                'type' => 'string',
                'nullable' => true,
            ],
            'badge_text' => [
                'name' => 'badge_text',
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
    'App\\Domain\\Entities\\RoleInheritance' => [
        "table" => 'role_inheritances',
        "primary_key" => 'id',
        "version" => null,
        "soft_delete" => null,
        "columns" => [
            'id' => [
                'name' => 'id',
                'type' => 'int',
                'nullable' => true,
            ],
            'parent_role_id' => [
                'name' => 'parent_role_id',
                'type' => 'int',
                'nullable' => false,
            ],
            'child_role_id' => [
                'name' => 'child_role_id',
                'type' => 'int',
                'nullable' => false,
            ],
        ],
    ],
    'App\\Domain\\Entities\\LegacyUserPassword' => [
        "table" => 'legacy_user_passwords',
        "primary_key" => 'id',
        "version" => null,
        "soft_delete" => null,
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
            'scheme' => [
                'name' => 'scheme',
                'type' => 'string',
                'nullable' => false,
            ],
            'hash' => [
                'name' => 'hash',
                'type' => 'string',
                'nullable' => false,
            ],
            'salt' => [
                'name' => 'salt',
                'type' => 'string',
                'nullable' => true,
            ],
            'extra' => [
                'name' => 'extra',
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
