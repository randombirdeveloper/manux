<?php

declare(strict_types=1);

return [
    'App\\Domain\\Entities\\UserFollow' => [
        'table' => 'user_follows',
        'primary_key' => 'id',
        'version' => null,
        'soft_delete' => null,
        'columns' => [
            'id' => [
                'name' => 'id',
                'type' => 'int',
                'nullable' => true,
            ],
            'follower_id' => [
                'name' => 'follower_id',
                'type' => 'int',
                'nullable' => false,
            ],
            'following_id' => [
                'name' => 'following_id',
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
    'App\\Domain\\Entities\\UserFriendship' => [
        'table' => 'user_friendships',
        'primary_key' => 'id',
        'version' => null,
        'soft_delete' => null,
        'columns' => [
            'id' => [
                'name' => 'id',
                'type' => 'int',
                'nullable' => true,
            ],
            'requester_id' => [
                'name' => 'requester_id',
                'type' => 'int',
                'nullable' => false,
            ],
            'addressee_id' => [
                'name' => 'addressee_id',
                'type' => 'int',
                'nullable' => false,
            ],
            'status' => [
                'name' => 'status',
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
    'App\\Domain\\Entities\\ProfileVisitor' => [
        'table' => 'profile_visitors',
        'primary_key' => 'id',
        'version' => null,
        'soft_delete' => null,
        'columns' => [
            'id' => [
                'name' => 'id',
                'type' => 'int',
                'nullable' => true,
            ],
            'profile_user_id' => [
                'name' => 'profile_user_id',
                'type' => 'int',
                'nullable' => false,
            ],
            'visitor_user_id' => [
                'name' => 'visitor_user_id',
                'type' => 'int',
                'nullable' => false,
            ],
            'visited_at' => [
                'name' => 'visited_at',
                'type' => 'string',
                'nullable' => false,
            ],
        ],
    ],
    'App\\Domain\\Entities\\UserPrivacySetting' => [
        'table' => 'user_privacy_settings',
        'primary_key' => 'user_id',
        'version' => null,
        'soft_delete' => null,
        'columns' => [
            'user_id' => [
                'name' => 'user_id',
                'type' => 'int',
                'nullable' => false,
            ],
            'profile_visibility' => [
                'name' => 'profile_visibility',
                'type' => 'string',
                'nullable' => false,
            ],
            'dm_privacy' => [
                'name' => 'dm_privacy',
                'type' => 'string',
                'nullable' => false,
            ],
            'birthday_visibility' => [
                'name' => 'birthday_visibility',
                'type' => 'string',
                'nullable' => false,
            ],
            'friends_visibility' => [
                'name' => 'friends_visibility',
                'type' => 'string',
                'nullable' => false,
            ],
            'show_profile_visitors' => [
                'name' => 'show_profile_visitors',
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
];
