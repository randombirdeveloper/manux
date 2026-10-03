<?php

declare(strict_types=1);

return array (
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
      'tenant_id' =>
      array (
        'name' => 'tenant_id',
        'type' => 'integer',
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
      'max_choices' =>
      array (
        'name' => 'max_choices',
        'type' => 'integer',
        'nullable' => false,
      ),
      'is_anonymous' =>
      array (
        'name' => 'is_anonymous',
        'type' => 'boolean',
        'nullable' => false,
      ),
      'results_visibility' =>
      array (
        'name' => 'results_visibility',
        'type' => 'string',
        'nullable' => false,
      ),
      'allow_revote' =>
      array (
        'name' => 'allow_revote',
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
      'is_wiki' =>
      array (
        'name' => 'is_wiki',
        'type' => 'boolean',
        'nullable' => false,
      ),
      'wiki_locked' =>
      array (
        'name' => 'wiki_locked',
        'type' => 'boolean',
        'nullable' => false,
      ),
      'last_edited_by' =>
      array (
        'name' => 'last_edited_by',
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
);
