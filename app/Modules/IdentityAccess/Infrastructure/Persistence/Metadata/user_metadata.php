<?php

declare(strict_types=1);

return [
    'App\\Domain\\Entities\\User' => [
        "table" => 'users',
        "primary_key" => 'id',
        "version" => 'version',
        "soft_delete" => 'deleted_at',
        "columns" => [
            'id' => [
                'name' => 'id',
                'type' => 'int',
                'nullable' => true,
            ],
            'username' => [
                'name' => 'username',
                'type' => 'string',
                'nullable' => false,
            ],
            'email' => [
                'name' => 'email',
                'type' => 'string',
                'nullable' => false,
            ],
            'password_hash' => [
                'name' => 'password_hash',
                'type' => 'string',
                'nullable' => false,
            ],
            'role_id' => [
                'name' => 'role_id',
                'type' => 'integer',
                'nullable' => false,
            ],
            'reputation' => [
                'name' => 'reputation',
                'type' => 'integer',
                'nullable' => false,
            ],
            'leaderboard_opt_out' => [
                'name' => 'leaderboard_opt_out',
                'type' => 'int',
                'nullable' => false,
            ],
            'avatar' => [
                'name' => 'avatar',
                'type' => 'string',
                'nullable' => true,
            ],
            'birthday' => [
                'name' => 'birthday',
                'type' => 'string',
                'nullable' => true,
            ],
            'cover_type' => [
                'name' => 'cover_type',
                'type' => 'string',
                'nullable' => false,
            ],
            'cover_gradient' => [
                'name' => 'cover_gradient',
                'type' => 'string',
                'nullable' => false,
            ],
            'cover_image' => [
                'name' => 'cover_image',
                'type' => 'string',
                'nullable' => true,
            ],
            'custom_title' => [
                'name' => 'custom_title',
                'type' => 'string',
                'nullable' => true,
            ],
            'signature' => [
                'name' => 'signature',
                'type' => 'string',
                'nullable' => true,
            ],
            'email_verified_at' => [
                'name' => 'email_verified_at',
                'type' => 'string',
                'nullable' => true,
            ],
            'email_verification_required' => [
                'name' => 'email_verification_required',
                'type' => 'int',
                'nullable' => false,
            ],
            'terms_agreed_version' => [
                'name' => 'terms_agreed_version',
                'type' => 'string',
                'nullable' => true,
            ],
            'terms_agreed_at' => [
                'name' => 'terms_agreed_at',
                'type' => 'string',
                'nullable' => true,
            ],
            'status' => [
                'name' => 'status',
                'type' => 'int',
                'nullable' => false,
            ],
            'is_active' => [
                'name' => 'is_active',
                'type' => 'boolean',
                'nullable' => false,
            ],
            'demo_user' => [
                'name' => 'demo_user',
                'type' => 'boolean',
                'nullable' => false,
            ],
            'two_factor_secret' => [
                'name' => 'two_factor_secret',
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
            'deleted_at' => [
                'name' => 'deleted_at',
                'type' => 'string',
                'nullable' => true,
            ],
            'banner_url' => [
                'name' => 'banner_url',
                'type' => 'string',
                'nullable' => true,
            ],
            'avatar_frame_id' => [
                'name' => 'avatar_frame_id',
                'type' => 'int',
                'nullable' => true,
            ],
            'secondary_role_ids' => [
                'name' => 'secondary_role_ids',
                'type' => 'string',
                'nullable' => true,
            ],
            'permission_combination_id' => [
                'name' => 'permission_combination_id',
                'type' => 'int',
                'nullable' => true,
            ],
            'version' => [
                'name' => 'version',
                'type' => 'int',
                'nullable' => false,
            ],
        ],
    ],
];
