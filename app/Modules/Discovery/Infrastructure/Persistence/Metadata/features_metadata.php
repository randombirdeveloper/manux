<?php

declare(strict_types=1);

return [
    'App\\Domain\\Entities\\CommunityFeature' => [
        'table' => 'community_features',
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
            'feature_key' => [
                'name' => 'feature_key',
                'type' => 'string',
                'nullable' => false,
            ],
            'is_enabled' => [
                'name' => 'is_enabled',
                'type' => 'int',
                'nullable' => false,
            ],
            'updated_at' => [
                'name' => 'updated_at',
                'type' => 'string',
                'nullable' => false,
            ],
        ],
    ],
    'App\\Domain\\Entities\\UserPreference' => [
        'table' => 'user_preferences',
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
            'default_feed_tab' => [
                'name' => 'default_feed_tab',
                'type' => 'string',
                'nullable' => false,
            ],
            'search_view_mode' => [
                'name' => 'search_view_mode',
                'type' => 'string',
                'nullable' => false,
            ],
            'revision' => [
                'name' => 'revision',
                'type' => 'integer',
                'nullable' => false,
            ],
            'updated_at' => [
                'name' => 'updated_at',
                'type' => 'string',
                'nullable' => false,
            ],
        ],
    ],
    'App\\Domain\\Entities\\ActivityItem' => [
        'table' => 'activity_items',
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
            'type' => [
                'name' => 'type',
                'type' => 'string',
                'nullable' => false,
            ],
            'subject_id' => [
                'name' => 'subject_id',
                'type' => 'integer',
                'nullable' => true,
            ],
            'subject_type' => [
                'name' => 'subject_type',
                'type' => 'string',
                'nullable' => true,
            ],
            'data' => [
                'name' => 'data',
                'type' => 'string',
                'nullable' => true,
            ],
            'visibility' => [
                'name' => 'visibility',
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
];
