<?php

declare(strict_types=1);

return [
    'App\\Domain\\Entities\\Report' => [
        "table" => 'reports',
        "primary_key" => 'id',
        "version" => null,
        "soft_delete" => null,
        "columns" => [
            'id' => [
                'name' => 'id',
                'type' => 'int',
                'nullable' => true,
            ],
            'reporter_id' => [
                'name' => 'reporter_id',
                'type' => 'integer',
                'nullable' => false,
            ],
            'target_type' => [
                'name' => 'target_type',
                'type' => 'string',
                'nullable' => false,
            ],
            'target_id' => [
                'name' => 'target_id',
                'type' => 'integer',
                'nullable' => false,
            ],
            'reason' => [
                'name' => 'reason',
                'type' => 'string',
                'nullable' => false,
            ],
            'status' => [
                'name' => 'status',
                'type' => 'int',
                'nullable' => false,
            ],
            'assigned_to' => [
                'name' => 'assigned_to',
                'type' => 'integer',
                'nullable' => true,
            ],
            'revision' => [
                'name' => 'revision',
                'type' => 'integer',
                'nullable' => false,
            ],
            'last_action_at' => [
                'name' => 'last_action_at',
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
    'App\\Domain\\Entities\\WarningReason' => [
        "table" => 'warning_reasons',
        "primary_key" => 'id',
        "version" => null,
        "soft_delete" => null,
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
    'App\\Domain\\Entities\\ThreadAdultContent' => [
        "table" => 'thread_adult_contents',
        "primary_key" => 'thread_id',
        "version" => null,
        "soft_delete" => null,
        "columns" => [
            'thread_id' => [
                'name' => 'thread_id',
                'type' => 'int',
                'nullable' => false,
            ],
            'tenant_id' => [
                'name' => 'tenant_id',
                'type' => 'string',
                'nullable' => false,
            ],
            'is_adult' => [
                'name' => 'is_adult',
                'type' => 'bool',
                'nullable' => false,
            ],
            'marked_by' => [
                'name' => 'marked_by',
                'type' => 'int',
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
    'App\\Domain\\Entities\\ModerationAction' => [
        'table' => 'moderation_actions',
        'primary_key' => 'id',
        'version' => null,
        'soft_delete' => null,
        'columns' => [
            'id' => [
                'name' => 'id',
                'type' => 'int',
                'nullable' => true,
            ],
            'tenant_id' => [
                'name' => 'tenant_id',
                'type' => 'string',
                'nullable' => false,
            ],
            'report_id' => [
                'name' => 'report_id',
                'type' => 'integer',
                'nullable' => false,
            ],
            'moderator_id' => [
                'name' => 'moderator_id',
                'type' => 'integer',
                'nullable' => false,
            ],
            'action_type' => [
                'name' => 'action_type',
                'type' => 'string',
                'nullable' => false,
            ],
            'note' => [
                'name' => 'note',
                'type' => 'string',
                'nullable' => true,
            ],
            'revision' => [
                'name' => 'revision',
                'type' => 'integer',
                'nullable' => false,
            ],
            'created_at' => [
                'name' => 'created_at',
                'type' => 'string',
                'nullable' => false,
            ],
        ],
    ],
    'App\\Domain\\Entities\\UserBan' => [
        'table' => 'user_bans',
        'primary_key' => 'id',
        'version' => null,
        'soft_delete' => null,
        'columns' => [
            'id' => [
                'name' => 'id',
                'type' => 'int',
                'nullable' => true,
            ],
            'tenant_id' => [
                'name' => 'tenant_id',
                'type' => 'string',
                'nullable' => false,
            ],
            'user_id' => [
                'name' => 'user_id',
                'type' => 'integer',
                'nullable' => false,
            ],
            'banned_by' => [
                'name' => 'banned_by',
                'type' => 'integer',
                'nullable' => false,
            ],
            'scope' => [
                'name' => 'scope',
                'type' => 'string',
                'nullable' => false,
            ],
            'category_id' => [
                'name' => 'category_id',
                'type' => 'integer',
                'nullable' => true,
            ],
            'reason' => [
                'name' => 'reason',
                'type' => 'string',
                'nullable' => false,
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
            'revoked_by' => [
                'name' => 'revoked_by',
                'type' => 'integer',
                'nullable' => true,
            ],
            'revocation_reason' => [
                'name' => 'revocation_reason',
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
    'App\\Domain\\Entities\\CategoryModerator' => [
        'table' => 'category_moderators',
        'primary_key' => 'id',
        'version' => null,
        'soft_delete' => null,
        'columns' => [
            'id' => [
                'name' => 'id',
                'type' => 'int',
                'nullable' => true,
            ],
            'tenant_id' => [
                'name' => 'tenant_id',
                'type' => 'string',
                'nullable' => false,
            ],
            'user_id' => [
                'name' => 'user_id',
                'type' => 'integer',
                'nullable' => false,
            ],
            'category_id' => [
                'name' => 'category_id',
                'type' => 'integer',
                'nullable' => false,
            ],
            'include_descendants' => [
                'name' => 'include_descendants',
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
