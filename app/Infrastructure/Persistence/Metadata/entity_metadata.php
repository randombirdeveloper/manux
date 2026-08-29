<?php

declare(strict_types=1);

return array (
  'App\\Domain\\Entities\\AuditLog' => 
  array (
    'table' => 'audit_logs',
    'primary_key' => 'id',
    'version' => NULL,
    'soft_delete' => NULL,
    'columns' => 
    array (
      'id' => 
      array (
        'name' => 'id',
        'type' => 'int',
        'nullable' => true,
      ),
      'user_id' => 
      array (
        'name' => 'user_id',
        'type' => 'integer',
        'nullable' => true,
      ),
      'action' => 
      array (
        'name' => 'action',
        'type' => 'string',
        'nullable' => false,
      ),
      'entity_type' => 
      array (
        'name' => 'entity_type',
        'type' => 'string',
        'nullable' => false,
      ),
      'entity_id' => 
      array (
        'name' => 'entity_id',
        'type' => 'string',
        'nullable' => false,
      ),
      'changes_json' => 
      array (
        'name' => 'changes_json',
        'type' => 'string',
        'nullable' => false,
      ),
      'ip_address' => 
      array (
        'name' => 'ip_address',
        'type' => 'string',
        'nullable' => false,
      ),
      'created_at' => 
      array (
        'name' => 'created_at',
        'type' => 'string',
        'nullable' => false,
      ),
    ),
  ),
  'App\\Domain\\Entities\\Badge' => 
  array (
    'table' => 'badges',
    'primary_key' => 'id',
    'version' => NULL,
    'soft_delete' => NULL,
    'columns' => 
    array (
      'id' => 
      array (
        'name' => 'id',
        'type' => 'int',
        'nullable' => true,
      ),
      'name' => 
      array (
        'name' => 'name',
        'type' => 'string',
        'nullable' => false,
      ),
      'description' => 
      array (
        'name' => 'description',
        'type' => 'string',
        'nullable' => false,
      ),
      'icon' => 
      array (
        'name' => 'icon',
        'type' => 'string',
        'nullable' => false,
      ),
      'min_reputation' => 
      array (
        'name' => 'min_reputation',
        'type' => 'integer',
        'nullable' => false,
      ),
      'created_at' => 
      array (
        'name' => 'created_at',
        'type' => 'string',
        'nullable' => false,
      ),
    ),
  ),
  'App\\Domain\\Entities\\Bookmark' => 
  array (
    'table' => 'bookmarks',
    'primary_key' => NULL,
    'version' => NULL,
    'soft_delete' => NULL,
    'columns' => 
    array (
      'user_id' => 
      array (
        'name' => 'user_id',
        'type' => 'integer',
        'nullable' => false,
      ),
      'thread_id' => 
      array (
        'name' => 'thread_id',
        'type' => 'integer',
        'nullable' => false,
      ),
      'created_at' => 
      array (
        'name' => 'created_at',
        'type' => 'string',
        'nullable' => false,
      ),
    ),
  ),
  'App\\Domain\\Entities\\Category' => 
  array (
    'table' => 'categories',
    'primary_key' => 'id',
    'version' => NULL,
    'soft_delete' => 'deleted_at',
    'columns' => 
    array (
      'id' => 
      array (
        'name' => 'id',
        'type' => 'int',
        'nullable' => true,
      ),
      'name' => 
      array (
        'name' => 'name',
        'type' => 'string',
        'nullable' => false,
      ),
      'slug' => 
      array (
        'name' => 'slug',
        'type' => 'string',
        'nullable' => false,
      ),
      'description' => 
      array (
        'name' => 'description',
        'type' => 'string',
        'nullable' => true,
      ),
      'parent_id' => 
      array (
        'name' => 'parent_id',
        'type' => 'integer',
        'nullable' => true,
      ),
      'icon' => 
      array (
        'name' => 'icon',
        'type' => 'string',
        'nullable' => true,
      ),
      'icon_type' => 
      array (
        'name' => 'icon_type',
        'type' => 'string',
        'nullable' => false,
      ),
      'layout_type' => 
      array (
        'name' => 'layout_type',
        'type' => 'string',
        'nullable' => false,
      ),
      'order_position' => 
      array (
        'name' => 'order_position',
        'type' => 'integer',
        'nullable' => false,
      ),
      'created_at' => 
      array (
        'name' => 'created_at',
        'type' => 'string',
        'nullable' => false,
      ),
      'updated_at' => 
      array (
        'name' => 'updated_at',
        'type' => 'string',
        'nullable' => false,
      ),
      'deleted_at' => 
      array (
        'name' => 'deleted_at',
        'type' => 'string',
        'nullable' => true,
      ),
    ),
  ),
  'App\\Domain\\Entities\\Conversation' => 
  array (
    'table' => 'conversations',
    'primary_key' => 'id',
    'version' => NULL,
    'soft_delete' => NULL,
    'columns' => 
    array (
      'id' => 
      array (
        'name' => 'id',
        'type' => 'int',
        'nullable' => true,
      ),
      'title' => 
      array (
        'name' => 'title',
        'type' => 'string',
        'nullable' => false,
      ),
      'creator_id' => 
      array (
        'name' => 'creator_id',
        'type' => 'integer',
        'nullable' => false,
      ),
      'created_at' => 
      array (
        'name' => 'created_at',
        'type' => 'string',
        'nullable' => false,
      ),
      'updated_at' => 
      array (
        'name' => 'updated_at',
        'type' => 'string',
        'nullable' => false,
      ),
    ),
  ),
  'App\\Domain\\Entities\\ConversationMessage' => 
  array (
    'table' => 'conversation_messages',
    'primary_key' => 'id',
    'version' => NULL,
    'soft_delete' => NULL,
    'columns' => 
    array (
      'id' => 
      array (
        'name' => 'id',
        'type' => 'int',
        'nullable' => true,
      ),
      'conversation_id' => 
      array (
        'name' => 'conversation_id',
        'type' => 'integer',
        'nullable' => false,
      ),
      'sender_id' => 
      array (
        'name' => 'sender_id',
        'type' => 'integer',
        'nullable' => false,
      ),
      'message' => 
      array (
        'name' => 'message',
        'type' => 'string',
        'nullable' => false,
      ),
      'is_read' => 
      array (
        'name' => 'is_read',
        'type' => 'boolean',
        'nullable' => false,
      ),
      'created_at' => 
      array (
        'name' => 'created_at',
        'type' => 'string',
        'nullable' => false,
      ),
    ),
  ),
  'App\\Domain\\Entities\\FailedJob' => 
  array (
    'table' => 'failed_jobs',
    'primary_key' => 'id',
    'version' => NULL,
    'soft_delete' => NULL,
    'columns' => 
    array (
      'id' => 
      array (
        'name' => 'id',
        'type' => 'int',
        'nullable' => true,
      ),
      'queue' => 
      array (
        'name' => 'queue',
        'type' => 'string',
        'nullable' => false,
      ),
      'payload' => 
      array (
        'name' => 'payload',
        'type' => 'text',
        'nullable' => false,
      ),
      'exception' => 
      array (
        'name' => 'exception',
        'type' => 'text',
        'nullable' => false,
      ),
      'failed_at' => 
      array (
        'name' => 'failed_at',
        'type' => 'string',
        'nullable' => false,
      ),
    ),
  ),
  'App\\Domain\\Entities\\LayoutRevision' => 
  array (
    'table' => 'layout_revisions',
    'primary_key' => 'id',
    'version' => NULL,
    'soft_delete' => NULL,
    'columns' => 
    array (
      'id' => 
      array (
        'name' => 'id',
        'type' => 'int',
        'nullable' => true,
      ),
      'layout_id' => 
      array (
        'name' => 'layout_id',
        'type' => 'integer',
        'nullable' => false,
      ),
      'version' => 
      array (
        'name' => 'version',
        'type' => 'integer',
        'nullable' => false,
      ),
      'data_json' => 
      array (
        'name' => 'data_json',
        'type' => 'text',
        'nullable' => false,
      ),
      'author_id' => 
      array (
        'name' => 'author_id',
        'type' => 'integer',
        'nullable' => false,
      ),
      'created_at' => 
      array (
        'name' => 'created_at',
        'type' => 'string',
        'nullable' => false,
      ),
    ),
  ),
  'App\\Domain\\Entities\\NotificationEntity' => 
  array (
    'table' => 'notifications',
    'primary_key' => 'id',
    'version' => NULL,
    'soft_delete' => NULL,
    'columns' => 
    array (
      'id' => 
      array (
        'name' => 'id',
        'type' => 'int',
        'nullable' => true,
      ),
      'user_id' => 
      array (
        'name' => 'user_id',
        'type' => 'integer',
        'nullable' => false,
      ),
      'type' => 
      array (
        'name' => 'type',
        'type' => 'string',
        'nullable' => false,
      ),
      'data' => 
      array (
        'name' => 'data',
        'type' => 'string',
        'nullable' => false,
      ),
      'read_at' => 
      array (
        'name' => 'read_at',
        'type' => 'string',
        'nullable' => true,
      ),
      'created_at' => 
      array (
        'name' => 'created_at',
        'type' => 'string',
        'nullable' => false,
      ),
    ),
  ),
  'App\\Domain\\Entities\\NotificationPreference' => 
  array (
    'table' => 'notification_preferences',
    'primary_key' => 'id',
    'version' => NULL,
    'soft_delete' => NULL,
    'columns' => 
    array (
      'id' => 
      array (
        'name' => 'id',
        'type' => 'int',
        'nullable' => true,
      ),
      'user_id' => 
      array (
        'name' => 'user_id',
        'type' => 'integer',
        'nullable' => false,
      ),
      'email_notifications' => 
      array (
        'name' => 'email_notifications',
        'type' => 'boolean',
        'nullable' => false,
      ),
      'database_notifications' => 
      array (
        'name' => 'database_notifications',
        'type' => 'boolean',
        'nullable' => false,
      ),
      'broadcast_notifications' => 
      array (
        'name' => 'broadcast_notifications',
        'type' => 'boolean',
        'nullable' => false,
      ),
    ),
  ),
  'App\\Domain\\Entities\\OAuthIdentity' => 
  array (
    'table' => 'oauth_identities',
    'primary_key' => 'id',
    'version' => NULL,
    'soft_delete' => NULL,
    'columns' => 
    array (
      'id' => 
      array (
        'name' => 'id',
        'type' => 'int',
        'nullable' => true,
      ),
      'user_id' => 
      array (
        'name' => 'user_id',
        'type' => 'integer',
        'nullable' => false,
      ),
      'provider' => 
      array (
        'name' => 'provider',
        'type' => 'string',
        'nullable' => false,
      ),
      'provider_user_id' => 
      array (
        'name' => 'provider_user_id',
        'type' => 'string',
        'nullable' => false,
      ),
      'email' => 
      array (
        'name' => 'email',
        'type' => 'string',
        'nullable' => false,
      ),
      'created_at' => 
      array (
        'name' => 'created_at',
        'type' => 'string',
        'nullable' => false,
      ),
      'updated_at' => 
      array (
        'name' => 'updated_at',
        'type' => 'string',
        'nullable' => false,
      ),
    ),
  ),
  'App\\Domain\\Entities\\OutboxMessage' => 
  array (
    'table' => 'outbox_messages',
    'primary_key' => 'id',
    'version' => NULL,
    'soft_delete' => NULL,
    'columns' => 
    array (
      'id' => 
      array (
        'name' => 'id',
        'type' => 'int',
        'nullable' => true,
      ),
      'event_name' => 
      array (
        'name' => 'event_name',
        'type' => 'string',
        'nullable' => false,
      ),
      'payload' => 
      array (
        'name' => 'payload',
        'type' => 'string',
        'nullable' => false,
      ),
      'status' => 
      array (
        'name' => 'status',
        'type' => 'string',
        'nullable' => false,
      ),
      'created_at' => 
      array (
        'name' => 'created_at',
        'type' => 'string',
        'nullable' => false,
      ),
      'processed_at' => 
      array (
        'name' => 'processed_at',
        'type' => 'string',
        'nullable' => true,
      ),
    ),
  ),
  'App\\Domain\\Entities\\PageLayout' => 
  array (
    'table' => 'page_layouts',
    'primary_key' => 'id',
    'version' => NULL,
    'soft_delete' => NULL,
    'columns' => 
    array (
      'id' => 
      array (
        'name' => 'id',
        'type' => 'int',
        'nullable' => true,
      ),
      'name' => 
      array (
        'name' => 'name',
        'type' => 'string',
        'nullable' => false,
      ),
      'slug' => 
      array (
        'name' => 'slug',
        'type' => 'string',
        'nullable' => false,
      ),
      'route_pattern' => 
      array (
        'name' => 'route_pattern',
        'type' => 'string',
        'nullable' => false,
      ),
      'layout_data' => 
      array (
        'name' => 'layout_data',
        'type' => 'text',
        'nullable' => false,
      ),
      'is_active' => 
      array (
        'name' => 'is_active',
        'type' => 'boolean',
        'nullable' => false,
      ),
      'tenant_id' => 
      array (
        'name' => 'tenant_id',
        'type' => 'string',
        'nullable' => false,
      ),
      'created_at' => 
      array (
        'name' => 'created_at',
        'type' => 'string',
        'nullable' => false,
      ),
      'updated_at' => 
      array (
        'name' => 'updated_at',
        'type' => 'string',
        'nullable' => false,
      ),
    ),
  ),
  'App\\Domain\\Entities\\PasswordReset' => 
  array (
    'table' => 'password_resets',
    'primary_key' => NULL,
    'version' => NULL,
    'soft_delete' => NULL,
    'columns' => 
    array (
      'email' => 
      array (
        'name' => 'email',
        'type' => 'string',
        'nullable' => false,
      ),
      'token' => 
      array (
        'name' => 'token',
        'type' => 'string',
        'nullable' => false,
      ),
      'created_at' => 
      array (
        'name' => 'created_at',
        'type' => 'string',
        'nullable' => false,
      ),
    ),
  ),
  'App\\Domain\\Entities\\Permission' => 
  array (
    'table' => 'permissions',
    'primary_key' => 'id',
    'version' => NULL,
    'soft_delete' => NULL,
    'columns' => 
    array (
      'id' => 
      array (
        'name' => 'id',
        'type' => 'int',
        'nullable' => true,
      ),
      'name' => 
      array (
        'name' => 'name',
        'type' => 'string',
        'nullable' => false,
      ),
      'slug' => 
      array (
        'name' => 'slug',
        'type' => 'string',
        'nullable' => false,
      ),
      'description' => 
      array (
        'name' => 'description',
        'type' => 'string',
        'nullable' => true,
      ),
      'created_at' => 
      array (
        'name' => 'created_at',
        'type' => 'string',
        'nullable' => false,
      ),
      'updated_at' => 
      array (
        'name' => 'updated_at',
        'type' => 'string',
        'nullable' => false,
      ),
    ),
  ),
  'App\\Domain\\Entities\\PersonalAccessTokenEntity' => 
  array (
    'table' => 'personal_access_tokens',
    'primary_key' => 'id',
    'version' => NULL,
    'soft_delete' => NULL,
    'columns' => 
    array (
      'id' => 
      array (
        'name' => 'id',
        'type' => 'int',
        'nullable' => true,
      ),
      'user_id' => 
      array (
        'name' => 'user_id',
        'type' => 'integer',
        'nullable' => false,
      ),
      'name' => 
      array (
        'name' => 'name',
        'type' => 'string',
        'nullable' => false,
      ),
      'token_hash' => 
      array (
        'name' => 'token_hash',
        'type' => 'string',
        'nullable' => false,
      ),
      'abilities_json' => 
      array (
        'name' => 'abilities_json',
        'type' => 'string',
        'nullable' => false,
      ),
      'last_used_at' => 
      array (
        'name' => 'last_used_at',
        'type' => 'string',
        'nullable' => true,
      ),
      'expires_at' => 
      array (
        'name' => 'expires_at',
        'type' => 'string',
        'nullable' => true,
      ),
      'revoked_at' => 
      array (
        'name' => 'revoked_at',
        'type' => 'string',
        'nullable' => true,
      ),
      'created_at' => 
      array (
        'name' => 'created_at',
        'type' => 'string',
        'nullable' => false,
      ),
    ),
  ),
  'App\\Domain\\Entities\\Poll' => 
  array (
    'table' => 'polls',
    'primary_key' => 'id',
    'version' => NULL,
    'soft_delete' => NULL,
    'columns' => 
    array (
      'id' => 
      array (
        'name' => 'id',
        'type' => 'int',
        'nullable' => true,
      ),
      'thread_id' => 
      array (
        'name' => 'thread_id',
        'type' => 'integer',
        'nullable' => false,
      ),
      'question' => 
      array (
        'name' => 'question',
        'type' => 'string',
        'nullable' => false,
      ),
      'is_multiple_choice' => 
      array (
        'name' => 'is_multiple_choice',
        'type' => 'boolean',
        'nullable' => false,
      ),
      'is_closed' => 
      array (
        'name' => 'is_closed',
        'type' => 'boolean',
        'nullable' => false,
      ),
      'expires_at' => 
      array (
        'name' => 'expires_at',
        'type' => 'string',
        'nullable' => true,
      ),
      'created_at' => 
      array (
        'name' => 'created_at',
        'type' => 'string',
        'nullable' => false,
      ),
    ),
  ),
  'App\\Domain\\Entities\\PollOption' => 
  array (
    'table' => 'poll_options',
    'primary_key' => 'id',
    'version' => NULL,
    'soft_delete' => NULL,
    'columns' => 
    array (
      'id' => 
      array (
        'name' => 'id',
        'type' => 'int',
        'nullable' => true,
      ),
      'poll_id' => 
      array (
        'name' => 'poll_id',
        'type' => 'integer',
        'nullable' => false,
      ),
      'option_text' => 
      array (
        'name' => 'option_text',
        'type' => 'string',
        'nullable' => false,
      ),
      'votes_count' => 
      array (
        'name' => 'votes_count',
        'type' => 'integer',
        'nullable' => false,
      ),
    ),
  ),
  'App\\Domain\\Entities\\Post' => 
  array (
    'table' => 'posts',
    'primary_key' => 'id',
    'version' => NULL,
    'soft_delete' => 'deleted_at',
    'columns' => 
    array (
      'id' => 
      array (
        'name' => 'id',
        'type' => 'int',
        'nullable' => true,
      ),
      'thread_id' => 
      array (
        'name' => 'thread_id',
        'type' => 'integer',
        'nullable' => false,
      ),
      'user_id' => 
      array (
        'name' => 'user_id',
        'type' => 'integer',
        'nullable' => false,
      ),
      'content' => 
      array (
        'name' => 'content',
        'type' => 'string',
        'nullable' => false,
      ),
      'is_solution' => 
      array (
        'name' => 'is_solution',
        'type' => 'boolean',
        'nullable' => false,
      ),
      'created_at' => 
      array (
        'name' => 'created_at',
        'type' => 'string',
        'nullable' => false,
      ),
      'updated_at' => 
      array (
        'name' => 'updated_at',
        'type' => 'string',
        'nullable' => false,
      ),
      'deleted_at' => 
      array (
        'name' => 'deleted_at',
        'type' => 'string',
        'nullable' => true,
      ),
    ),
  ),
  'App\\Domain\\Entities\\PostRevision' => 
  array (
    'table' => 'post_revisions',
    'primary_key' => 'id',
    'version' => NULL,
    'soft_delete' => NULL,
    'columns' => 
    array (
      'id' => 
      array (
        'name' => 'id',
        'type' => 'int',
        'nullable' => true,
      ),
      'post_id' => 
      array (
        'name' => 'post_id',
        'type' => 'integer',
        'nullable' => false,
      ),
      'user_id' => 
      array (
        'name' => 'user_id',
        'type' => 'integer',
        'nullable' => false,
      ),
      'old_content' => 
      array (
        'name' => 'old_content',
        'type' => 'string',
        'nullable' => false,
      ),
      'new_content' => 
      array (
        'name' => 'new_content',
        'type' => 'string',
        'nullable' => false,
      ),
      'edit_reason' => 
      array (
        'name' => 'edit_reason',
        'type' => 'string',
        'nullable' => true,
      ),
      'created_at' => 
      array (
        'name' => 'created_at',
        'type' => 'string',
        'nullable' => false,
      ),
    ),
  ),
  'App\\Domain\\Entities\\Report' => 
  array (
    'table' => 'reports',
    'primary_key' => 'id',
    'version' => NULL,
    'soft_delete' => NULL,
    'columns' => 
    array (
      'id' => 
      array (
        'name' => 'id',
        'type' => 'int',
        'nullable' => true,
      ),
      'reporter_id' => 
      array (
        'name' => 'reporter_id',
        'type' => 'integer',
        'nullable' => false,
      ),
      'target_type' => 
      array (
        'name' => 'target_type',
        'type' => 'string',
        'nullable' => false,
      ),
      'target_id' => 
      array (
        'name' => 'target_id',
        'type' => 'integer',
        'nullable' => false,
      ),
      'reason' => 
      array (
        'name' => 'reason',
        'type' => 'string',
        'nullable' => false,
      ),
      'status' => 
      array (
        'name' => 'status',
        'type' => 'string',
        'nullable' => false,
      ),
      'created_at' => 
      array (
        'name' => 'created_at',
        'type' => 'string',
        'nullable' => false,
      ),
    ),
  ),
  'App\\Domain\\Entities\\Role' => 
  array (
    'table' => 'roles',
    'primary_key' => 'id',
    'version' => NULL,
    'soft_delete' => NULL,
    'columns' => 
    array (
      'id' => 
      array (
        'name' => 'id',
        'type' => 'int',
        'nullable' => true,
      ),
      'name' => 
      array (
        'name' => 'name',
        'type' => 'string',
        'nullable' => false,
      ),
      'slug' => 
      array (
        'name' => 'slug',
        'type' => 'string',
        'nullable' => false,
      ),
      'code' => 
      array (
        'name' => 'code',
        'type' => 'string',
        'nullable' => true,
      ),
      'description' => 
      array (
        'name' => 'description',
        'type' => 'string',
        'nullable' => true,
      ),
      'is_system' => 
      array (
        'name' => 'is_system',
        'type' => 'boolean',
        'nullable' => false,
      ),
      'is_default' => 
      array (
        'name' => 'is_default',
        'type' => 'boolean',
        'nullable' => false,
      ),
      'badge' => 
      array (
        'name' => 'badge',
        'type' => 'string',
        'nullable' => true,
      ),
      'created_at' => 
      array (
        'name' => 'created_at',
        'type' => 'string',
        'nullable' => false,
      ),
      'updated_at' => 
      array (
        'name' => 'updated_at',
        'type' => 'string',
        'nullable' => false,
      ),
    ),
  ),
  'App\\Domain\\Entities\\RolePermission' => 
  array (
    'table' => 'role_permissions',
    'primary_key' => 'id',
    'version' => NULL,
    'soft_delete' => NULL,
    'columns' => 
    array (
      'id' => 
      array (
        'name' => 'id',
        'type' => 'int',
        'nullable' => true,
      ),
      'role_id' => 
      array (
        'name' => 'role_id',
        'type' => 'integer',
        'nullable' => false,
      ),
      'permission_id' => 
      array (
        'name' => 'permission_id',
        'type' => 'integer',
        'nullable' => false,
      ),
    ),
  ),
  'App\\Domain\\Entities\\SystemSetting' => 
  array (
    'table' => 'system_settings',
    'primary_key' => 'key_name',
    'version' => NULL,
    'soft_delete' => NULL,
    'columns' => 
    array (
      'key_name' => 
      array (
        'name' => 'key_name',
        'type' => 'string',
        'nullable' => false,
      ),
      'value_text' => 
      array (
        'name' => 'value_text',
        'type' => 'text',
        'nullable' => false,
      ),
      'updated_at' => 
      array (
        'name' => 'updated_at',
        'type' => 'string',
        'nullable' => false,
      ),
    ),
  ),
  'App\\Domain\\Entities\\Tag' => 
  array (
    'table' => 'tags',
    'primary_key' => 'id',
    'version' => NULL,
    'soft_delete' => NULL,
    'columns' => 
    array (
      'id' => 
      array (
        'name' => 'id',
        'type' => 'int',
        'nullable' => true,
      ),
      'name' => 
      array (
        'name' => 'name',
        'type' => 'string',
        'nullable' => false,
      ),
      'slug' => 
      array (
        'name' => 'slug',
        'type' => 'string',
        'nullable' => false,
      ),
      'color' => 
      array (
        'name' => 'color',
        'type' => 'string',
        'nullable' => false,
      ),
      'icon' => 
      array (
        'name' => 'icon',
        'type' => 'string',
        'nullable' => false,
      ),
      'thread_count' => 
      array (
        'name' => 'thread_count',
        'type' => 'integer',
        'nullable' => false,
      ),
      'created_at' => 
      array (
        'name' => 'created_at',
        'type' => 'string',
        'nullable' => false,
      ),
    ),
  ),
  'App\\Domain\\Entities\\ThemeCustomization' => 
  array (
    'table' => 'theme_customizations',
    'primary_key' => 'id',
    'version' => NULL,
    'soft_delete' => NULL,
    'columns' => 
    array (
      'id' => 
      array (
        'name' => 'id',
        'type' => 'int',
        'nullable' => true,
      ),
      'theme_name' => 
      array (
        'name' => 'theme_name',
        'type' => 'string',
        'nullable' => false,
      ),
      'section' => 
      array (
        'name' => 'section',
        'type' => 'string',
        'nullable' => false,
      ),
      'key_name' => 
      array (
        'name' => 'key_name',
        'type' => 'string',
        'nullable' => false,
      ),
      'value_text' => 
      array (
        'name' => 'value_text',
        'type' => 'text',
        'nullable' => false,
      ),
      'tenant_id' => 
      array (
        'name' => 'tenant_id',
        'type' => 'string',
        'nullable' => false,
      ),
      'created_at' => 
      array (
        'name' => 'created_at',
        'type' => 'string',
        'nullable' => false,
      ),
      'updated_at' => 
      array (
        'name' => 'updated_at',
        'type' => 'string',
        'nullable' => false,
      ),
    ),
  ),
  'App\\Domain\\Entities\\Thread' => 
  array (
    'table' => 'threads',
    'primary_key' => 'id',
    'version' => 'version',
    'soft_delete' => 'deleted_at',
    'columns' => 
    array (
      'id' => 
      array (
        'name' => 'id',
        'type' => 'int',
        'nullable' => true,
      ),
      'category_id' => 
      array (
        'name' => 'category_id',
        'type' => 'integer',
        'nullable' => false,
      ),
      'user_id' => 
      array (
        'name' => 'user_id',
        'type' => 'integer',
        'nullable' => false,
      ),
      'title' => 
      array (
        'name' => 'title',
        'type' => 'string',
        'nullable' => false,
      ),
      'slug' => 
      array (
        'name' => 'slug',
        'type' => 'string',
        'nullable' => false,
      ),
      'content' => 
      array (
        'name' => 'content',
        'type' => 'text',
        'nullable' => true,
      ),
      'is_locked' => 
      array (
        'name' => 'is_locked',
        'type' => 'boolean',
        'nullable' => false,
      ),
      'is_pinned' => 
      array (
        'name' => 'is_pinned',
        'type' => 'boolean',
        'nullable' => false,
      ),
      'views' => 
      array (
        'name' => 'views',
        'type' => 'integer',
        'nullable' => false,
      ),
      'created_at' => 
      array (
        'name' => 'created_at',
        'type' => 'string',
        'nullable' => false,
      ),
      'updated_at' => 
      array (
        'name' => 'updated_at',
        'type' => 'string',
        'nullable' => false,
      ),
      'deleted_at' => 
      array (
        'name' => 'deleted_at',
        'type' => 'string',
        'nullable' => true,
      ),
      'version' => 
      array (
        'name' => 'version',
        'type' => 'int',
        'nullable' => false,
      ),
    ),
  ),
  'App\\Domain\\Entities\\ThreadSubscription' => 
  array (
    'table' => 'thread_subscriptions',
    'primary_key' => NULL,
    'version' => NULL,
    'soft_delete' => NULL,
    'columns' => 
    array (
      'user_id' => 
      array (
        'name' => 'user_id',
        'type' => 'integer',
        'nullable' => false,
      ),
      'thread_id' => 
      array (
        'name' => 'thread_id',
        'type' => 'integer',
        'nullable' => false,
      ),
      'created_at' => 
      array (
        'name' => 'created_at',
        'type' => 'string',
        'nullable' => false,
      ),
    ),
  ),
  'App\\Domain\\Entities\\ThreadTag' => 
  array (
    'table' => 'thread_tags',
    'primary_key' => NULL,
    'version' => NULL,
    'soft_delete' => NULL,
    'columns' => 
    array (
      'thread_id' => 
      array (
        'name' => 'thread_id',
        'type' => 'integer',
        'nullable' => false,
      ),
      'tag_id' => 
      array (
        'name' => 'tag_id',
        'type' => 'integer',
        'nullable' => false,
      ),
    ),
  ),
  'App\\Domain\\Entities\\User' => 
  array (
    'table' => 'users',
    'primary_key' => 'id',
    'version' => 'version',
    'soft_delete' => 'deleted_at',
    'columns' => 
    array (
      'id' => 
      array (
        'name' => 'id',
        'type' => 'int',
        'nullable' => true,
      ),
      'username' => 
      array (
        'name' => 'username',
        'type' => 'string',
        'nullable' => false,
      ),
      'email' => 
      array (
        'name' => 'email',
        'type' => 'string',
        'nullable' => false,
      ),
      'password_hash' => 
      array (
        'name' => 'password_hash',
        'type' => 'string',
        'nullable' => false,
      ),
      'role_id' => 
      array (
        'name' => 'role_id',
        'type' => 'integer',
        'nullable' => false,
      ),
      'reputation' => 
      array (
        'name' => 'reputation',
        'type' => 'integer',
        'nullable' => false,
      ),
      'is_active' => 
      array (
        'name' => 'is_active',
        'type' => 'boolean',
        'nullable' => false,
      ),
      'demo_user' => 
      array (
        'name' => 'demo_user',
        'type' => 'boolean',
        'nullable' => false,
      ),
      'two_factor_secret' => 
      array (
        'name' => 'two_factor_secret',
        'type' => 'string',
        'nullable' => true,
      ),
      'created_at' => 
      array (
        'name' => 'created_at',
        'type' => 'string',
        'nullable' => false,
      ),
      'updated_at' => 
      array (
        'name' => 'updated_at',
        'type' => 'string',
        'nullable' => false,
      ),
      'deleted_at' => 
      array (
        'name' => 'deleted_at',
        'type' => 'string',
        'nullable' => true,
      ),
      'version' => 
      array (
        'name' => 'version',
        'type' => 'int',
        'nullable' => false,
      ),
    ),
  ),
  'App\\Domain\\Entities\\UserBadge' => 
  array (
    'table' => 'user_badges',
    'primary_key' => NULL,
    'version' => NULL,
    'soft_delete' => NULL,
    'columns' => 
    array (
      'user_id' => 
      array (
        'name' => 'user_id',
        'type' => 'integer',
        'nullable' => false,
      ),
      'badge_id' => 
      array (
        'name' => 'badge_id',
        'type' => 'integer',
        'nullable' => false,
      ),
      'awarded_at' => 
      array (
        'name' => 'awarded_at',
        'type' => 'string',
        'nullable' => false,
      ),
    ),
  ),
  'App\\Domain\\Entities\\Vote' => 
  array (
    'table' => 'votes',
    'primary_key' => 'id',
    'version' => NULL,
    'soft_delete' => NULL,
    'columns' => 
    array (
      'id' => 
      array (
        'name' => 'id',
        'type' => 'int',
        'nullable' => true,
      ),
      'user_id' => 
      array (
        'name' => 'user_id',
        'type' => 'integer',
        'nullable' => false,
      ),
      'votable_type' => 
      array (
        'name' => 'votable_type',
        'type' => 'string',
        'nullable' => false,
      ),
      'votable_id' => 
      array (
        'name' => 'votable_id',
        'type' => 'integer',
        'nullable' => false,
      ),
      'value' => 
      array (
        'name' => 'value',
        'type' => 'integer',
        'nullable' => false,
      ),
      'created_at' => 
      array (
        'name' => 'created_at',
        'type' => 'string',
        'nullable' => false,
      ),
    ),
  ),
  'App\\Domain\\Entities\\Webhook' => 
  array (
    'table' => 'webhooks',
    'primary_key' => 'id',
    'version' => NULL,
    'soft_delete' => NULL,
    'columns' => 
    array (
      'id' => 
      array (
        'name' => 'id',
        'type' => 'int',
        'nullable' => true,
      ),
      'event' => 
      array (
        'name' => 'event',
        'type' => 'string',
        'nullable' => false,
      ),
      'target_url' => 
      array (
        'name' => 'target_url',
        'type' => 'text',
        'nullable' => false,
      ),
      'secret' => 
      array (
        'name' => 'secret',
        'type' => 'string',
        'nullable' => false,
      ),
      'status' => 
      array (
        'name' => 'status',
        'type' => 'string',
        'nullable' => false,
      ),
      'created_at' => 
      array (
        'name' => 'created_at',
        'type' => 'string',
        'nullable' => false,
      ),
    ),
  ),
);
