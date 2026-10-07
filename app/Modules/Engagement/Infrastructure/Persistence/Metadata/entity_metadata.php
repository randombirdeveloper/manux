<?php

declare(strict_types=1);

return array_merge([
    'App\\Domain\\Entities\\Badge' => [
        "table" => 'badges',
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
            'description' => [
                'name' => 'description',
                'type' => 'string',
                'nullable' => false,
            ],
            'icon' => [
                'name' => 'icon',
                'type' => 'string',
                'nullable' => false,
            ],
            'min_reputation' => [
                'name' => 'min_reputation',
                'type' => 'integer',
                'nullable' => false,
            ],
            'is_active' => [
                'name' => 'is_active',
                'type' => 'boolean',
                'nullable' => false,
            ],
            'created_at' => [
                'name' => 'created_at',
                'type' => 'string',
                'nullable' => false,
            ],
        ],
    ],
    'App\\Domain\\Entities\\BlockRoleLimit' => [
        "table" => 'block_role_limits',
        "primary_key" => 'role_id',
        "version" => null,
        "soft_delete" => null,
        "columns" => [
            'role_id' => [
                'name' => 'role_id',
                'type' => 'int',
                'nullable' => false,
            ],
            'max_blocks' => [
                'name' => 'max_blocks',
                'type' => 'int',
                'nullable' => false,
            ],
        ],
    ],
    'App\\Domain\\Entities\\Bookmark' => [
        "table" => 'bookmarks',
        "primary_key" => null,
        "version" => null,
        "soft_delete" => null,
        "columns" => [
            'user_id' => [
                'name' => 'user_id',
                'type' => 'integer',
                'nullable' => false,
            ],
            'thread_id' => [
                'name' => 'thread_id',
                'type' => 'integer',
                'nullable' => false,
            ],
            'created_at' => [
                'name' => 'created_at',
                'type' => 'string',
                'nullable' => false,
            ],
            'tenant_id' => [
                'name' => 'tenant_id',
                'type' => 'string',
                'nullable' => true,
            ],
        ],
    ],
    'App\\Domain\\Entities\\DailyQuest' => [
        "table" => 'daily_quests',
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
            'description' => [
                'name' => 'description',
                'type' => 'string',
                'nullable' => false,
            ],
            'criteria_json' => [
                'name' => 'criteria_json',
                'type' => 'string',
                'nullable' => false,
            ],
            'reward_points' => [
                'name' => 'reward_points',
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
    'App\\Domain\\Entities\\PostReaction' => [
        "table" => 'post_reactions',
        "primary_key" => 'id',
        "version" => null,
        "soft_delete" => null,
        "columns" => [
            'id' => [
                'name' => 'id',
                'type' => 'int',
                'nullable' => true,
            ],
            'tenant_id' => [
                'name' => 'tenant_id',
                'type' => 'int',
                'nullable' => false,
            ],
            'post_id' => [
                'name' => 'post_id',
                'type' => 'int',
                'nullable' => false,
            ],
            'user_id' => [
                'name' => 'user_id',
                'type' => 'int',
                'nullable' => false,
            ],
            'reaction_type' => [
                'name' => 'reaction_type',
                'type' => 'string',
                'nullable' => false,
            ],
            'created_at' => [
                'name' => 'created_at',
                'type' => 'string',
                'nullable' => true,
            ],
        ],
    ],
    'App\\Domain\\Entities\\ReputationPurchase' => [
        "table" => 'reputation_purchases',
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
            'item_id' => [
                'name' => 'item_id',
                'type' => 'int',
                'nullable' => false,
            ],
            'cost' => [
                'name' => 'cost',
                'type' => 'int',
                'nullable' => false,
            ],
            'item_type' => [
                'name' => 'item_type',
                'type' => 'string',
                'nullable' => false,
            ],
            'config_json' => [
                'name' => 'config_json',
                'type' => 'string',
                'nullable' => false,
            ],
            'expires_at' => [
                'name' => 'expires_at',
                'type' => 'string',
                'nullable' => true,
            ],
            'purchased_at' => [
                'name' => 'purchased_at',
                'type' => 'string',
                'nullable' => false,
            ],
        ],
    ],
    'App\\Domain\\Entities\\ReputationShopItem' => [
        "table" => 'reputation_shop_items',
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
            'type' => [
                'name' => 'type',
                'type' => 'string',
                'nullable' => false,
            ],
            'cost' => [
                'name' => 'cost',
                'type' => 'int',
                'nullable' => false,
            ],
            'config_json' => [
                'name' => 'config_json',
                'type' => 'string',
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
    'App\\Domain\\Entities\\UserBadge' => [
        "table" => 'user_badges',
        "primary_key" => null,
        "version" => null,
        "soft_delete" => null,
        "columns" => [
            'user_id' => [
                'name' => 'user_id',
                'type' => 'integer',
                'nullable' => false,
            ],
            'badge_id' => [
                'name' => 'badge_id',
                'type' => 'integer',
                'nullable' => false,
            ],
            'awarded_at' => [
                'name' => 'awarded_at',
                'type' => 'string',
                'nullable' => false,
            ],
        ],
    ],
    'App\\Domain\\Entities\\UserBlock' => [
        "table" => 'user_blocks',
        "primary_key" => 'id',
        "version" => null,
        "soft_delete" => null,
        "columns" => [
            'id' => [
                'name' => 'id',
                'type' => 'int',
                'nullable' => true,
            ],
            'blocker_id' => [
                'name' => 'blocker_id',
                'type' => 'int',
                'nullable' => false,
            ],
            'blocked_id' => [
                'name' => 'blocked_id',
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
    'App\\Domain\\Entities\\UserQuestProgress' => [
        "table" => 'user_quest_progress',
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
            'quest_id' => [
                'name' => 'quest_id',
                'type' => 'int',
                'nullable' => false,
            ],
            'progress' => [
                'name' => 'progress',
                'type' => 'int',
                'nullable' => false,
            ],
            'completed_at' => [
                'name' => 'completed_at',
                'type' => 'string',
                'nullable' => true,
            ],
            'rewarded_at' => [
                'name' => 'rewarded_at',
                'type' => 'string',
                'nullable' => true,
            ],
            'date' => [
                'name' => 'date',
                'type' => 'string',
                'nullable' => false,
            ],
        ],
    ],
    'App\\Domain\\Entities\\UserStreak' => [
        "table" => 'user_streaks',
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
            'current_streak' => [
                'name' => 'current_streak',
                'type' => 'int',
                'nullable' => false,
            ],
            'longest_streak' => [
                'name' => 'longest_streak',
                'type' => 'int',
                'nullable' => false,
            ],
            'last_activity_date' => [
                'name' => 'last_activity_date',
                'type' => 'string',
                'nullable' => false,
            ],
        ],
    ],
    'App\\Domain\\Entities\\Vote' => [
        "table" => 'votes',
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
            'votable_type' => [
                'name' => 'votable_type',
                'type' => 'string',
                'nullable' => false,
            ],
            'votable_id' => [
                'name' => 'votable_id',
                'type' => 'integer',
                'nullable' => false,
            ],
            'value' => [
                'name' => 'value',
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
], \App\Core\FileLoader::load('metadata.engagement.bookmark'));
