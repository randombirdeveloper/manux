<?php

declare(strict_types=1);

return [
    'App\\Domain\\Entities\\Conversation' => [
        "table" => 'conversations',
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
            'creator_id' => [
                'name' => 'creator_id',
                'type' => 'integer',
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
    'App\\Domain\\Entities\\ConversationMessage' => [
        "table" => 'conversation_messages',
        "primary_key" => 'id',
        "version" => NULL,
        "soft_delete" => NULL,
        "columns" => [
            'id' => [
                'name' => 'id',
                'type' => 'int',
                'nullable' => true,
            ],
            'conversation_id' => [
                'name' => 'conversation_id',
                'type' => 'integer',
                'nullable' => false,
            ],
            'sender_id' => [
                'name' => 'sender_id',
                'type' => 'integer',
                'nullable' => false,
            ],
            'message' => [
                'name' => 'message',
                'type' => 'string',
                'nullable' => false,
            ],
            'is_read' => [
                'name' => 'is_read',
                'type' => 'boolean',
                'nullable' => false,
            ],
            'read_at' => [
                'name' => 'read_at',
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
    'App\\Domain\\Entities\\DmConversation' => [
        "table" => 'dm_conversations',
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
            'tenant_id' => [
                'name' => 'tenant_id',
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
    'App\\Domain\\Entities\\DmMessage' => [
        "table" => 'dm_messages',
        "primary_key" => 'id',
        "version" => NULL,
        "soft_delete" => NULL,
        "columns" => [
            'id' => [
                'name' => 'id',
                'type' => 'int',
                'nullable' => true,
            ],
            'conversation_id' => [
                'name' => 'conversation_id',
                'type' => 'int',
                'nullable' => false,
            ],
            'sender_id' => [
                'name' => 'sender_id',
                'type' => 'int',
                'nullable' => false,
            ],
            'body' => [
                'name' => 'body',
                'type' => 'string',
                'nullable' => false,
            ],
            'is_read' => [
                'name' => 'is_read',
                'type' => 'int',
                'nullable' => false,
            ],
            'deleted' => [
                'name' => 'deleted',
                'type' => 'int',
                'nullable' => false,
            ],
            'deleted_at' => [
                'name' => 'deleted_at',
                'type' => 'string',
                'nullable' => true,
            ],
            'deleted_by' => [
                'name' => 'deleted_by',
                'type' => 'int',
                'nullable' => true,
            ],
            'created_at' => [
                'name' => 'created_at',
                'type' => 'string',
                'nullable' => false,
            ],
        ],
    ],
    'App\\Domain\\Entities\\DmParticipant' => [
        "table" => 'dm_participants',
        "primary_key" => NULL,
        "version" => NULL,
        "soft_delete" => NULL,
        "columns" => [
            'conversation_id' => [
                'name' => 'conversation_id',
                'type' => 'int',
                'nullable' => false,
            ],
            'user_id' => [
                'name' => 'user_id',
                'type' => 'int',
                'nullable' => false,
            ],
            'is_typing' => [
                'name' => 'is_typing',
                'type' => 'int',
                'nullable' => false,
            ],
            'last_typing_at' => [
                'name' => 'last_typing_at',
                'type' => 'string',
                'nullable' => true,
            ],
            'last_seen_message_id' => [
                'name' => 'last_seen_message_id',
                'type' => 'int',
                'nullable' => true,
            ],
        ],
    ],
    'App\\Domain\\Entities\\NotificationEntity' => [
        "table" => 'notifications',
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
                'type' => 'integer',
                'nullable' => false,
            ],
            'type' => [
                'name' => 'type',
                'type' => 'string',
                'nullable' => false,
            ],
            'data' => [
                'name' => 'data',
                'type' => 'string',
                'nullable' => false,
            ],
            'is_read' => [
                'name' => 'is_read',
                'type' => 'int',
                'nullable' => false,
            ],
            'read_at' => [
                'name' => 'read_at',
                'type' => 'string',
                'nullable' => true,
            ],
            'group_key' => [
                'name' => 'group_key',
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
    'App\\Domain\\Entities\\NotificationPreference' => [
        "table" => 'notification_preferences',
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
                'type' => 'integer',
                'nullable' => false,
            ],
            'email_notifications' => [
                'name' => 'email_notifications',
                'type' => 'boolean',
                'nullable' => false,
            ],
            'database_notifications' => [
                'name' => 'database_notifications',
                'type' => 'boolean',
                'nullable' => false,
            ],
            'broadcast_notifications' => [
                'name' => 'broadcast_notifications',
                'type' => 'boolean',
                'nullable' => false,
            ],
            'digest_frequency' => [
                'name' => 'digest_frequency',
                'type' => 'string',
                'nullable' => false,
            ],
            'quiet_hours_start' => [
                'name' => 'quiet_hours_start',
                'type' => 'int',
                'nullable' => true,
            ],
            'quiet_hours_end' => [
                'name' => 'quiet_hours_end',
                'type' => 'int',
                'nullable' => true,
            ],
        ],
    ],
    'App\\Domain\\Entities\\NotificationDelivery' => [
        'table' => 'notification_deliveries',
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
            'channel' => [
                'name' => 'channel',
                'type' => 'string',
                'nullable' => false,
            ],
            'period_key' => [
                'name' => 'period_key',
                'type' => 'string',
                'nullable' => false,
            ],
            'status' => [
                'name' => 'status',
                'type' => 'int',
                'nullable' => false,
            ],
            'sent_at' => [
                'name' => 'sent_at',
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
