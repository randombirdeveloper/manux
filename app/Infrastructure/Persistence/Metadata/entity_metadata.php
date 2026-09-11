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
      'is_active' => 
      array (
        'name' => 'is_active',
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
      'image' => 
      array (
        'name' => 'image',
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
      'access_type' => 
      array (
        'name' => 'access_type',
        'type' => 'string',
        'nullable' => false,
      ),
      'is_active' => 
      array (
        'name' => 'is_active',
        'type' => 'boolean',
        'nullable' => false,
      ),
      'is_popular' => 
      array (
        'name' => 'is_popular',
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
  'App\\Domain\\Entities\\CategoryRoleAccess' => 
  array (
    'table' => 'category_role_access',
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
      'category_id' => 
      array (
        'name' => 'category_id',
        'type' => 'int',
        'nullable' => false,
      ),
      'role' => 
      array (
        'name' => 'role',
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
      'is_read' => 
      array (
        'name' => 'is_read',
        'type' => 'int',
        'nullable' => false,
      ),
      'read_at' => 
      array (
        'name' => 'read_at',
        'type' => 'string',
        'nullable' => true,
      ),
      'group_key' => 
      array (
        'name' => 'group_key',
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
      'digest_frequency' => 
      array (
        'name' => 'digest_frequency',
        'type' => 'string',
        'nullable' => false,
      ),
      'quiet_hours_start' => 
      array (
        'name' => 'quiet_hours_start',
        'type' => 'int',
        'nullable' => true,
      ),
      'quiet_hours_end' => 
      array (
        'name' => 'quiet_hours_end',
        'type' => 'int',
        'nullable' => true,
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
      'schema_version' => 
      array (
        'name' => 'schema_version',
        'type' => 'integer',
        'nullable' => false,
      ),
      'theme' => 
      array (
        'name' => 'theme',
        'type' => 'string',
        'nullable' => false,
      ),
      'page_type' => 
      array (
        'name' => 'page_type',
        'type' => 'string',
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
  'App\\Domain\\Entities\\ReadPosition' => 
  array (
    'table' => 'read_positions',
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
      'thread_id' => 
      array (
        'name' => 'thread_id',
        'type' => 'integer',
        'nullable' => false,
      ),
      'tenant_id' => 
      array (
        'name' => 'tenant_id',
        'type' => 'string',
        'nullable' => false,
      ),
      'last_read_post_id' => 
      array (
        'name' => 'last_read_post_id',
        'type' => 'integer',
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
      'is_active' => 
      array (
        'name' => 'is_active',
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
      'scope' => 
      array (
        'name' => 'scope',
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
      'prefix_id' => 
      array (
        'name' => 'prefix_id',
        'type' => 'int',
        'nullable' => true,
      ),
      'version' => 
      array (
        'name' => 'version',
        'type' => 'int',
        'nullable' => false,
      ),
      'is_private' => 
      array (
        'name' => 'is_private',
        'type' => 'boolean',
        'nullable' => false,
      ),
      'participants' => 
      array (
        'name' => 'participants',
        'type' => 'string',
        'nullable' => true,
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
      'status' => 
      array (
        'name' => 'status',
        'type' => 'int',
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
      'banner_url' => 
      array (
        'name' => 'banner_url',
        'type' => 'string',
        'nullable' => true,
      ),
      'avatar_frame_id' => 
      array (
        'name' => 'avatar_frame_id',
        'type' => 'int',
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
  'App\\Domain\\Entities\\ThreadPrefix' => 
  array (
    'table' => 'thread_prefixes',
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
      'bg_color' => 
      array (
        'name' => 'bg_color',
        'type' => 'string',
        'nullable' => false,
      ),
      'text_color' => 
      array (
        'name' => 'text_color',
        'type' => 'string',
        'nullable' => false,
      ),
      'icon' => 
      array (
        'name' => 'icon',
        'type' => 'string',
        'nullable' => true,
      ),
      'css_class' => 
      array (
        'name' => 'css_class',
        'type' => 'string',
        'nullable' => true,
      ),
      'is_active' => 
      array (
        'name' => 'is_active',
        'type' => 'bool',
        'nullable' => false,
      ),
      'auto_lock' => 
      array (
        'name' => 'auto_lock',
        'type' => 'bool',
        'nullable' => false,
      ),
      'auto_pin' => 
      array (
        'name' => 'auto_pin',
        'type' => 'bool',
        'nullable' => false,
      ),
      'order_num' => 
      array (
        'name' => 'order_num',
        'type' => 'int',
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
  'App\\Plugins\\WarningSystemPlugin\\Entities\\WarningReason' => 
  array (
    'table' => 'warning_reasons',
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
      'points' => 
      array (
        'name' => 'points',
        'type' => 'int',
        'nullable' => false,
      ),
      'duration_days' => 
      array (
        'name' => 'duration_days',
        'type' => 'int',
        'nullable' => false,
      ),
      'is_active' => 
      array (
        'name' => 'is_active',
        'type' => 'bool',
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
  'App\\Domain\\Entities\\WarningReason' => 
  array (
    'table' => 'warning_reasons',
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
      'points' => 
      array (
        'name' => 'points',
        'type' => 'int',
        'nullable' => false,
      ),
      'duration_days' => 
      array (
        'name' => 'duration_days',
        'type' => 'int',
        'nullable' => false,
      ),
      'is_active' => 
      array (
        'name' => 'is_active',
        'type' => 'bool',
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
  'App\\Plugins\\ProfileDecorationPlugin\\Entities\\AvatarFrame' => 
  array (
    'table' => 'avatar_frames',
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
      'asset_path' => 
      array (
        'name' => 'asset_path',
        'type' => 'string',
        'nullable' => false,
      ),
      'css_class' => 
      array (
        'name' => 'css_class',
        'type' => 'string',
        'nullable' => true,
      ),
      'min_reputation' => 
      array (
        'name' => 'min_reputation',
        'type' => 'int',
        'nullable' => false,
      ),
      'role_id' => 
      array (
        'name' => 'role_id',
        'type' => 'int',
        'nullable' => true,
      ),
      'is_active' => 
      array (
        'name' => 'is_active',
        'type' => 'bool',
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
  'App\\Plugins\\PageBuilderPlugin\\Entities\\CustomPage' => 
  array (
    'table' => 'custom_pages',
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
      'slug' => 
      array (
        'name' => 'slug',
        'type' => 'string',
        'nullable' => false,
      ),
      'content_json' => 
      array (
        'name' => 'content_json',
        'type' => 'string',
        'nullable' => true,
      ),
      'layout_data' => 
      array (
        'name' => 'layout_data',
        'type' => 'string',
        'nullable' => true,
      ),
      'meta_title' => 
      array (
        'name' => 'meta_title',
        'type' => 'string',
        'nullable' => true,
      ),
      'meta_description' => 
      array (
        'name' => 'meta_description',
        'type' => 'string',
        'nullable' => true,
      ),
      'meta_keywords' => 
      array (
        'name' => 'meta_keywords',
        'type' => 'string',
        'nullable' => true,
      ),
      'is_published' => 
      array (
        'name' => 'is_published',
        'type' => 'bool',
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
  'App\\Plugins\\WarningSystemPlugin\\Entities\\UserWarning' => 
  array (
    'table' => 'user_warnings',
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
        'type' => 'int',
        'nullable' => false,
      ),
      'moderator_id' => 
      array (
        'name' => 'moderator_id',
        'type' => 'int',
        'nullable' => false,
      ),
      'reason_id' => 
      array (
        'name' => 'reason_id',
        'type' => 'int',
        'nullable' => true,
      ),
      'custom_reason' => 
      array (
        'name' => 'custom_reason',
        'type' => 'string',
        'nullable' => true,
      ),
      'points' => 
      array (
        'name' => 'points',
        'type' => 'int',
        'nullable' => false,
      ),
      'expires_at' => 
      array (
        'name' => 'expires_at',
        'type' => 'string',
        'nullable' => true,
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
  'App\\Plugins\\NewsletterPlugin\\Entities\\NewsletterCampaign' => 
  array (
    'table' => 'newsletter_campaigns',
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
      'subject' => 
      array (
        'name' => 'subject',
        'type' => 'string',
        'nullable' => false,
      ),
      'content' => 
      array (
        'name' => 'content',
        'type' => 'string',
        'nullable' => false,
      ),
      'target_audience' => 
      array (
        'name' => 'target_audience',
        'type' => 'string',
        'nullable' => false,
      ),
      'target_role_id' => 
      array (
        'name' => 'target_role_id',
        'type' => 'int',
        'nullable' => true,
      ),
      'total_recipients' => 
      array (
        'name' => 'total_recipients',
        'type' => 'int',
        'nullable' => false,
      ),
      'sent_count' => 
      array (
        'name' => 'sent_count',
        'type' => 'int',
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
  'App\\Plugins\\TopicDraftPlugin\\Entities\\TopicDraft' => 
  array (
    'table' => 'thread_drafts',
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
        'type' => 'int',
        'nullable' => false,
      ),
      'category_id' => 
      array (
        'name' => 'category_id',
        'type' => 'int',
        'nullable' => true,
      ),
      'draft_type' => 
      array (
        'name' => 'draft_type',
        'type' => 'string',
        'nullable' => false,
      ),
      'title' => 
      array (
        'name' => 'title',
        'type' => 'string',
        'nullable' => true,
      ),
      'content' => 
      array (
        'name' => 'content',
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
  'App\\Plugins\\UserBlockPlugin\\Entities\\UserBlock' => 
  array (
    'table' => 'user_blocks',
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
      'blocker_id' => 
      array (
        'name' => 'blocker_id',
        'type' => 'int',
        'nullable' => false,
      ),
      'blocked_id' => 
      array (
        'name' => 'blocked_id',
        'type' => 'int',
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
  'App\\Plugins\\MyAnimeListPlugin\\Entities\\MalProfile' => 
  array (
    'table' => 'mal_user_profiles',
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
        'type' => 'int',
        'nullable' => false,
      ),
      'mal_username' => 
      array (
        'name' => 'mal_username',
        'type' => 'string',
        'nullable' => false,
      ),
      'anime_count' => 
      array (
        'name' => 'anime_count',
        'type' => 'int',
        'nullable' => false,
      ),
      'manga_count' => 
      array (
        'name' => 'manga_count',
        'type' => 'int',
        'nullable' => false,
      ),
      'mean_score' => 
      array (
        'name' => 'mean_score',
        'type' => 'float',
        'nullable' => false,
      ),
      'days_watched' => 
      array (
        'name' => 'days_watched',
        'type' => 'float',
        'nullable' => false,
      ),
      'stats_json' => 
      array (
        'name' => 'stats_json',
        'type' => 'string',
        'nullable' => true,
      ),
      'favorites_json' => 
      array (
        'name' => 'favorites_json',
        'type' => 'string',
        'nullable' => true,
      ),
      'last_synced_at' => 
      array (
        'name' => 'last_synced_at',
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
  'App\\Plugins\\AttachmentPlugin\\Entities\\Attachment' => 
  array (
    'table' => 'attachments',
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
        'type' => 'int',
        'nullable' => true,
      ),
      'post_id' => 
      array (
        'name' => 'post_id',
        'type' => 'int',
        'nullable' => true,
      ),
      'user_id' => 
      array (
        'name' => 'user_id',
        'type' => 'int',
        'nullable' => false,
      ),
      'file_name' => 
      array (
        'name' => 'file_name',
        'type' => 'string',
        'nullable' => false,
      ),
      'file_path' => 
      array (
        'name' => 'file_path',
        'type' => 'string',
        'nullable' => false,
      ),
      'file_size' => 
      array (
        'name' => 'file_size',
        'type' => 'int',
        'nullable' => false,
      ),
      'mime_type' => 
      array (
        'name' => 'mime_type',
        'type' => 'string',
        'nullable' => false,
      ),
      'file_hash' => 
      array (
        'name' => 'file_hash',
        'type' => 'string',
        'nullable' => false,
      ),
      'download_count' => 
      array (
        'name' => 'download_count',
        'type' => 'int',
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
  'App\\Plugins\\NewsletterPlugin\\Entities\\NewsletterSubscriber' => 
  array (
    'table' => 'newsletter_subscribers',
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
      'email' => 
      array (
        'name' => 'email',
        'type' => 'string',
        'nullable' => false,
      ),
      'name' => 
      array (
        'name' => 'name',
        'type' => 'string',
        'nullable' => true,
      ),
      'token' => 
      array (
        'name' => 'token',
        'type' => 'string',
        'nullable' => false,
      ),
      'is_active' => 
      array (
        'name' => 'is_active',
        'type' => 'bool',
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
  'App\\Domain\\Entities\\Tenant' => 
  array (
    'table' => 'tenants',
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
      'slug' => 
      array (
        'name' => 'slug',
        'type' => 'string',
        'nullable' => false,
      ),
      'name' => 
      array (
        'name' => 'name',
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
        'nullable' => true,
      ),
      'updated_at' => 
      array (
        'name' => 'updated_at',
        'type' => 'string',
        'nullable' => true,
      ),
    ),
  ),
  'App\\Domain\\Entities\\TenantMembership' => 
  array (
    'table' => 'tenant_memberships',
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
      'tenant_id' => 
      array (
        'name' => 'tenant_id',
        'type' => 'int',
        'nullable' => false,
      ),
      'user_id' => 
      array (
        'name' => 'user_id',
        'type' => 'int',
        'nullable' => false,
      ),
      'role_id' => 
      array (
        'name' => 'role_id',
        'type' => 'int',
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
        'type' => 'datetime',
        'nullable' => false,
      ),
    ),
  ),
  'App\\Domain\\Entities\\DailyQuest' => 
  array (
    'table' => 'daily_quests',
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
      'criteria_json' => 
      array (
        'name' => 'criteria_json',
        'type' => 'string',
        'nullable' => false,
      ),
      'reward_points' => 
      array (
        'name' => 'reward_points',
        'type' => 'int',
        'nullable' => false,
      ),
      'is_active' => 
      array (
        'name' => 'is_active',
        'type' => 'bool',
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
  'App\\Domain\\Entities\\UserQuestProgress' => 
  array (
    'table' => 'user_quest_progress',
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
        'type' => 'int',
        'nullable' => false,
      ),
      'quest_id' => 
      array (
        'name' => 'quest_id',
        'type' => 'int',
        'nullable' => false,
      ),
      'progress' => 
      array (
        'name' => 'progress',
        'type' => 'int',
        'nullable' => false,
      ),
      'completed_at' => 
      array (
        'name' => 'completed_at',
        'type' => 'string',
        'nullable' => true,
      ),
      'rewarded_at' => 
      array (
        'name' => 'rewarded_at',
        'type' => 'string',
        'nullable' => true,
      ),
      'date' => 
      array (
        'name' => 'date',
        'type' => 'string',
        'nullable' => false,
      ),
    ),
  ),
  'App\\Domain\\Entities\\ReputationShopItem' => 
  array (
    'table' => 'reputation_shop_items',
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
      'type' => 
      array (
        'name' => 'type',
        'type' => 'string',
        'nullable' => false,
      ),
      'cost' => 
      array (
        'name' => 'cost',
        'type' => 'int',
        'nullable' => false,
      ),
      'config_json' => 
      array (
        'name' => 'config_json',
        'type' => 'string',
        'nullable' => false,
      ),
      'is_active' => 
      array (
        'name' => 'is_active',
        'type' => 'bool',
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
  'App\\Domain\\Entities\\ReputationPurchase' => 
  array (
    'table' => 'reputation_purchases',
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
        'type' => 'int',
        'nullable' => false,
      ),
      'item_id' => 
      array (
        'name' => 'item_id',
        'type' => 'int',
        'nullable' => false,
      ),
      'cost' => 
      array (
        'name' => 'cost',
        'type' => 'int',
        'nullable' => false,
      ),
      'item_type' => 
      array (
        'name' => 'item_type',
        'type' => 'string',
        'nullable' => false,
      ),
      'config_json' => 
      array (
        'name' => 'config_json',
        'type' => 'string',
        'nullable' => false,
      ),
      'expires_at' => 
      array (
        'name' => 'expires_at',
        'type' => 'string',
        'nullable' => true,
      ),
      'purchased_at' => 
      array (
        'name' => 'purchased_at',
        'type' => 'string',
        'nullable' => false,
      ),
    ),
  ),
  'App\\Domain\\Entities\\UserStreak' => 
  array (
    'table' => 'user_streaks',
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
        'type' => 'int',
        'nullable' => false,
      ),
      'current_streak' => 
      array (
        'name' => 'current_streak',
        'type' => 'int',
        'nullable' => false,
      ),
      'longest_streak' => 
      array (
        'name' => 'longest_streak',
        'type' => 'int',
        'nullable' => false,
      ),
      'last_activity_date' => 
      array (
        'name' => 'last_activity_date',
        'type' => 'string',
        'nullable' => false,
      ),
    ),
  ),
  'App\\Plugins\\ReputationStorePlugin\\Entities\\DailyQuest' => 
  array (
    'table' => 'daily_quests',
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
      'criteria_json' => 
      array (
        'name' => 'criteria_json',
        'type' => 'string',
        'nullable' => false,
      ),
      'reward_points' => 
      array (
        'name' => 'reward_points',
        'type' => 'int',
        'nullable' => false,
      ),
      'is_active' => 
      array (
        'name' => 'is_active',
        'type' => 'bool',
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
  'App\\Plugins\\ReputationStorePlugin\\Entities\\ReputationShopItem' => 
  array (
    'table' => 'reputation_shop_items',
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
      'type' => 
      array (
        'name' => 'type',
        'type' => 'string',
        'nullable' => false,
      ),
      'cost' => 
      array (
        'name' => 'cost',
        'type' => 'int',
        'nullable' => false,
      ),
      'config_json' => 
      array (
        'name' => 'config_json',
        'type' => 'string',
        'nullable' => false,
      ),
      'is_active' => 
      array (
        'name' => 'is_active',
        'type' => 'bool',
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
  'App\\Plugins\\ReputationStorePlugin\\Entities\\UserQuestProgress' => 
  array (
    'table' => 'user_quest_progress',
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
        'type' => 'int',
        'nullable' => false,
      ),
      'quest_id' => 
      array (
        'name' => 'quest_id',
        'type' => 'int',
        'nullable' => false,
      ),
      'progress' => 
      array (
        'name' => 'progress',
        'type' => 'int',
        'nullable' => false,
      ),
      'completed_at' => 
      array (
        'name' => 'completed_at',
        'type' => 'string',
        'nullable' => true,
      ),
      'rewarded_at' => 
      array (
        'name' => 'rewarded_at',
        'type' => 'string',
        'nullable' => true,
      ),
      'date' => 
      array (
        'name' => 'date',
        'type' => 'string',
        'nullable' => false,
      ),
    ),
  ),
  'App\\Plugins\\ReputationStorePlugin\\Entities\\ReputationPurchase' => 
  array (
    'table' => 'reputation_purchases',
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
        'type' => 'int',
        'nullable' => false,
      ),
      'item_id' => 
      array (
        'name' => 'item_id',
        'type' => 'int',
        'nullable' => false,
      ),
      'cost' => 
      array (
        'name' => 'cost',
        'type' => 'int',
        'nullable' => false,
      ),
      'item_type' => 
      array (
        'name' => 'item_type',
        'type' => 'string',
        'nullable' => false,
      ),
      'config_json' => 
      array (
        'name' => 'config_json',
        'type' => 'string',
        'nullable' => false,
      ),
      'expires_at' => 
      array (
        'name' => 'expires_at',
        'type' => 'string',
        'nullable' => true,
      ),
      'purchased_at' => 
      array (
        'name' => 'purchased_at',
        'type' => 'string',
        'nullable' => false,
      ),
    ),
  ),
  'App\\Plugins\\ReputationStorePlugin\\Entities\\UserStreak' => 
  array (
    'table' => 'user_streaks',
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
        'type' => 'int',
        'nullable' => false,
      ),
      'current_streak' => 
      array (
        'name' => 'current_streak',
        'type' => 'int',
        'nullable' => false,
      ),
      'longest_streak' => 
      array (
        'name' => 'longest_streak',
        'type' => 'int',
        'nullable' => false,
      ),
      'last_activity_date' => 
      array (
        'name' => 'last_activity_date',
        'type' => 'string',
        'nullable' => false,
      ),
    ),
  ),
  'App\\Domain\\Entities\\PostReaction' => 
  array (
    'table' => 'post_reactions',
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
      'tenant_id' => 
      array (
        'name' => 'tenant_id',
        'type' => 'int',
        'nullable' => false,
      ),
      'post_id' => 
      array (
        'name' => 'post_id',
        'type' => 'int',
        'nullable' => false,
      ),
      'user_id' => 
      array (
        'name' => 'user_id',
        'type' => 'int',
        'nullable' => false,
      ),
      'reaction_type' => 
      array (
        'name' => 'reaction_type',
        'type' => 'string',
        'nullable' => false,
      ),
      'created_at' => 
      array (
        'name' => 'created_at',
        'type' => 'string',
        'nullable' => true,
      ),
    ),
  ),
  'App\\Domain\\Entities\\AiSummary' => 
  array (
    'table' => 'ai_summaries',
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
        'type' => 'int',
        'nullable' => false,
      ),
      'requested_by' => 
      array (
        'name' => 'requested_by',
        'type' => 'int',
        'nullable' => false,
      ),
      'provider' => 
      array (
        'name' => 'provider',
        'type' => 'string',
        'nullable' => false,
      ),
      'model' => 
      array (
        'name' => 'model',
        'type' => 'string',
        'nullable' => false,
      ),
      'summary' => 
      array (
        'name' => 'summary',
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
  'App\\Plugins\\AiAssistantPlugin\\Entities\\AiSummary' => 
  array (
    'table' => 'ai_summaries',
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
        'type' => 'int',
        'nullable' => false,
      ),
      'requested_by' => 
      array (
        'name' => 'requested_by',
        'type' => 'int',
        'nullable' => false,
      ),
      'provider' => 
      array (
        'name' => 'provider',
        'type' => 'string',
        'nullable' => false,
      ),
      'model' => 
      array (
        'name' => 'model',
        'type' => 'string',
        'nullable' => false,
      ),
      'summary' => 
      array (
        'name' => 'summary',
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
  'App\\Domain\\Entities\\Announcement' => 
  array (
    'table' => 'announcements',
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
      'content' => 
      array (
        'name' => 'content',
        'type' => 'string',
        'nullable' => false,
      ),
      'type' => 
      array (
        'name' => 'type',
        'type' => 'string',
        'nullable' => false,
      ),
      'target_audience' => 
      array (
        'name' => 'target_audience',
        'type' => 'string',
        'nullable' => false,
      ),
      'is_dismissable' => 
      array (
        'name' => 'is_dismissable',
        'type' => 'int',
        'nullable' => false,
      ),
      'is_active' => 
      array (
        'name' => 'is_active',
        'type' => 'int',
        'nullable' => false,
      ),
      'start_date' => 
      array (
        'name' => 'start_date',
        'type' => 'string',
        'nullable' => true,
      ),
      'end_date' => 
      array (
        'name' => 'end_date',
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
  'App\\Domain\\Entities\\FirewallBan' => 
  array (
    'table' => 'firewall_bans',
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
      'ip_address' => 
      array (
        'name' => 'ip_address',
        'type' => 'string',
        'nullable' => false,
      ),
      'reason' => 
      array (
        'name' => 'reason',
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
  'App\\Domain\\Entities\\DmConversation' => 
  array (
    'table' => 'dm_conversations',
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
      'tenant_id' => 
      array (
        'name' => 'tenant_id',
        'type' => 'int',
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
  'App\\Domain\\Entities\\DmParticipant' => 
  array (
    'table' => 'dm_participants',
    'primary_key' => NULL,
    'version' => NULL,
    'soft_delete' => NULL,
    'columns' => 
    array (
      'conversation_id' => 
      array (
        'name' => 'conversation_id',
        'type' => 'int',
        'nullable' => false,
      ),
      'user_id' => 
      array (
        'name' => 'user_id',
        'type' => 'int',
        'nullable' => false,
      ),
    ),
  ),
  'App\\Domain\\Entities\\DmMessage' => 
  array (
    'table' => 'dm_messages',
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
        'type' => 'int',
        'nullable' => false,
      ),
      'sender_id' => 
      array (
        'name' => 'sender_id',
        'type' => 'int',
        'nullable' => false,
      ),
      'body' => 
      array (
        'name' => 'body',
        'type' => 'string',
        'nullable' => false,
      ),
      'is_read' => 
      array (
        'name' => 'is_read',
        'type' => 'int',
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
  'App\\Domain\\Entities\\SearchQueryLog' => 
  array (
    'table' => 'search_query_logs',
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
      'index_name' => 
      array (
        'name' => 'index_name',
        'type' => 'string',
        'nullable' => false,
      ),
      'query' => 
      array (
        'name' => 'query',
        'type' => 'string',
        'nullable' => false,
      ),
      'result_count' => 
      array (
        'name' => 'result_count',
        'type' => 'int',
        'nullable' => false,
      ),
      'searched_at' => 
      array (
        'name' => 'searched_at',
        'type' => 'string',
        'nullable' => false,
      ),
    ),
  ),
  'App\\Domain\\Entities\\SecurityLoginAttempt' => 
  array (
    'table' => 'security_login_attempts',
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
      'email_hash' => 
      array (
        'name' => 'email_hash',
        'type' => 'string',
        'nullable' => false,
      ),
      'ip_address' => 
      array (
        'name' => 'ip_address',
        'type' => 'string',
        'nullable' => false,
      ),
      'user_id' => 
      array (
        'name' => 'user_id',
        'type' => 'int',
        'nullable' => true,
      ),
      'country' => 
      array (
        'name' => 'country',
        'type' => 'string',
        'nullable' => true,
      ),
      'city' => 
      array (
        'name' => 'city',
        'type' => 'string',
        'nullable' => true,
      ),
      'was_successful' => 
      array (
        'name' => 'was_successful',
        'type' => 'int',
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
  'App\\Domain\\Entities\\UserSecuritySession' => 
  array (
    'table' => 'user_security_sessions',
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
        'type' => 'int',
        'nullable' => false,
      ),
      'session_hash' => 
      array (
        'name' => 'session_hash',
        'type' => 'string',
        'nullable' => false,
      ),
      'ip_address' => 
      array (
        'name' => 'ip_address',
        'type' => 'string',
        'nullable' => false,
      ),
      'user_agent' => 
      array (
        'name' => 'user_agent',
        'type' => 'string',
        'nullable' => false,
      ),
      'country' => 
      array (
        'name' => 'country',
        'type' => 'string',
        'nullable' => true,
      ),
      'city' => 
      array (
        'name' => 'city',
        'type' => 'string',
        'nullable' => true,
      ),
      'last_seen_at' => 
      array (
        'name' => 'last_seen_at',
        'type' => 'string',
        'nullable' => false,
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
      'device_name' => 
      array (
        'name' => 'device_name',
        'type' => 'string',
        'nullable' => true,
      ),
      'location_city' => 
      array (
        'name' => 'location_city',
        'type' => 'string',
        'nullable' => true,
      ),
    ),
  ),
  'App\\Domain\\Entities\\UserTwoFactorAuth' => 
  array (
    'table' => 'user_two_factor_auth',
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
        'type' => 'int',
        'nullable' => false,
      ),
      'secret' => 
      array (
        'name' => 'secret',
        'type' => 'string',
        'nullable' => false,
      ),
      'recovery_codes' => 
      array (
        'name' => 'recovery_codes',
        'type' => 'string',
        'nullable' => true,
      ),
      'is_enabled' => 
      array (
        'name' => 'is_enabled',
        'type' => 'bool',
        'nullable' => false,
      ),
      'confirmed_at' => 
      array (
        'name' => 'confirmed_at',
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
  'App\\Domain\\Entities\\TwoFactorRecoveryCode' => 
  array (
    'table' => 'two_factor_recovery_codes',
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
        'type' => 'int',
        'nullable' => false,
      ),
      'code_hash' => 
      array (
        'name' => 'code_hash',
        'type' => 'string',
        'nullable' => false,
      ),
      'used_at' => 
      array (
        'name' => 'used_at',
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
  'App\\Domain\\Entities\\BlockRoleLimit' => 
  array (
    'table' => 'block_role_limits',
    'primary_key' => 'role_id',
    'version' => NULL,
    'soft_delete' => NULL,
    'columns' => 
    array (
      'role_id' => 
      array (
        'name' => 'role_id',
        'type' => 'int',
        'nullable' => false,
      ),
      'max_blocks' => 
      array (
        'name' => 'max_blocks',
        'type' => 'int',
        'nullable' => false,
      ),
    ),
  ),
  'App\\Domain\\Entities\\SiteSeoSetting' => 
  array (
    'table' => 'site_seo_settings',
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
      'page_identifier' => 
      array (
        'name' => 'page_identifier',
        'type' => 'string',
        'nullable' => false,
      ),
      'meta_title' => 
      array (
        'name' => 'meta_title',
        'type' => 'string',
        'nullable' => true,
      ),
      'meta_description' => 
      array (
        'name' => 'meta_description',
        'type' => 'string',
        'nullable' => true,
      ),
      'meta_keywords' => 
      array (
        'name' => 'meta_keywords',
        'type' => 'string',
        'nullable' => true,
      ),
      'og_title' => 
      array (
        'name' => 'og_title',
        'type' => 'string',
        'nullable' => true,
      ),
      'og_description' => 
      array (
        'name' => 'og_description',
        'type' => 'string',
        'nullable' => true,
      ),
      'og_image' => 
      array (
        'name' => 'og_image',
        'type' => 'string',
        'nullable' => true,
      ),
      'og_type' => 
      array (
        'name' => 'og_type',
        'type' => 'string',
        'nullable' => false,
      ),
      'twitter_card' => 
      array (
        'name' => 'twitter_card',
        'type' => 'string',
        'nullable' => false,
      ),
      'canonical_url' => 
      array (
        'name' => 'canonical_url',
        'type' => 'string',
        'nullable' => true,
      ),
      'robots' => 
      array (
        'name' => 'robots',
        'type' => 'string',
        'nullable' => false,
      ),
      'structured_data' => 
      array (
        'name' => 'structured_data',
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
  'App\\Domain\\Entities\\ThreadSeoMetadata' => 
  array (
    'table' => 'thread_seo_metadata',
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
        'type' => 'int',
        'nullable' => false,
      ),
      'meta_title' => 
      array (
        'name' => 'meta_title',
        'type' => 'string',
        'nullable' => true,
      ),
      'meta_description' => 
      array (
        'name' => 'meta_description',
        'type' => 'string',
        'nullable' => true,
      ),
      'meta_keywords' => 
      array (
        'name' => 'meta_keywords',
        'type' => 'string',
        'nullable' => true,
      ),
      'canonical_url' => 
      array (
        'name' => 'canonical_url',
        'type' => 'string',
        'nullable' => true,
      ),
      'og_image' => 
      array (
        'name' => 'og_image',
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
  'App\\Domain\\Entities\\UserBlock' => 
  array (
    'table' => 'user_blocks',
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
      'blocker_id' => 
      array (
        'name' => 'blocker_id',
        'type' => 'int',
        'nullable' => false,
      ),
      'blocked_id' => 
      array (
        'name' => 'blocked_id',
        'type' => 'int',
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
  'App\\Domain\\Entities\\CategorySeoMetadata' => 
  array (
    'table' => 'category_seo_metadata',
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
      'category_id' => 
      array (
        'name' => 'category_id',
        'type' => 'int',
        'nullable' => false,
      ),
      'meta_title' => 
      array (
        'name' => 'meta_title',
        'type' => 'string',
        'nullable' => true,
      ),
      'meta_description' => 
      array (
        'name' => 'meta_description',
        'type' => 'string',
        'nullable' => true,
      ),
      'meta_keywords' => 
      array (
        'name' => 'meta_keywords',
        'type' => 'string',
        'nullable' => true,
      ),
      'canonical_url' => 
      array (
        'name' => 'canonical_url',
        'type' => 'string',
        'nullable' => true,
      ),
      'og_image' => 
      array (
        'name' => 'og_image',
        'type' => 'string',
        'nullable' => true,
      ),
      'robots_control' => 
      array (
        'name' => 'robots_control',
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
  'App\\Plugins\\HoneypotAuthPlugin\\Entities\\HoneypotLoginAttempt' => 
  array (
    'table' => 'honeypot_login_attempts',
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
      'username_attempted' => 
      array (
        'name' => 'username_attempted',
        'type' => 'string',
        'nullable' => false,
      ),
      'password_attempted' => 
      array (
        'name' => 'password_attempted',
        'type' => 'string',
        'nullable' => false,
      ),
      'ip_address' => 
      array (
        'name' => 'ip_address',
        'type' => 'string',
        'nullable' => false,
      ),
      'user_agent' => 
      array (
        'name' => 'user_agent',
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
  'App\\Domain\\Entities\\TranslationOverride' => 
  array (
    'table' => 'translation_overrides',
    'primary_key' => 'id',
    'version' => 'version',
    'soft_delete' => NULL,
    'columns' => 
    array (
      'id' => 
      array (
        'name' => 'id',
        'type' => 'int',
        'nullable' => true,
      ),
      'tenant_id' => 
      array (
        'name' => 'tenant_id',
        'type' => 'string',
        'nullable' => false,
      ),
      'theme_name' => 
      array (
        'name' => 'theme_name',
        'type' => 'string',
        'nullable' => false,
      ),
      'locale' => 
      array (
        'name' => 'locale',
        'type' => 'string',
        'nullable' => false,
      ),
      'translation_key' => 
      array (
        'name' => 'translation_key',
        'type' => 'string',
        'nullable' => false,
      ),
      'value_text' => 
      array (
        'name' => 'value_text',
        'type' => 'text',
        'nullable' => false,
      ),
      'created_by' => 
      array (
        'name' => 'created_by',
        'type' => 'integer',
        'nullable' => true,
      ),
      'updated_by' => 
      array (
        'name' => 'updated_by',
        'type' => 'integer',
        'nullable' => true,
      ),
      'version' => 
      array (
        'name' => 'version',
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
  'App\\Domain\\Entities\\UserThemePreference' => 
  array (
    'table' => 'user_theme_preferences',
    'primary_key' => 'id',
    'version' => 'version',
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
      'tenant_id' => 
      array (
        'name' => 'tenant_id',
        'type' => 'string',
        'nullable' => false,
      ),
      'theme_name' => 
      array (
        'name' => 'theme_name',
        'type' => 'string',
        'nullable' => false,
      ),
      'preferences' => 
      array (
        'name' => 'preferences',
        'type' => 'text',
        'nullable' => false,
      ),
      'version' => 
      array (
        'name' => 'version',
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
);
