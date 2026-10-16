<?php

declare(strict_types=1);

return  [
  'App\\Domain\\Entities\\Poll' =>
   [
    'table' => 'polls',
    'primary_key' => 'id',
    'version' => null,
    'soft_delete' => null,
    'columns' =>
     [
      'id' =>
       [
        'name' => 'id',
        'type' => 'int',
        'nullable' => true,
      ],
      'tenant_id' =>
       [
        'name' => 'tenant_id',
        'type' => 'integer',
        'nullable' => true,
      ],
      'thread_id' =>
       [
        'name' => 'thread_id',
        'type' => 'integer',
        'nullable' => false,
      ],
      'question' =>
       [
        'name' => 'question',
        'type' => 'string',
        'nullable' => false,
      ],
      'is_multiple_choice' =>
       [
        'name' => 'is_multiple_choice',
        'type' => 'boolean',
        'nullable' => false,
      ],
      'max_choices' =>
       [
        'name' => 'max_choices',
        'type' => 'integer',
        'nullable' => false,
      ],
      'is_anonymous' =>
       [
        'name' => 'is_anonymous',
        'type' => 'boolean',
        'nullable' => false,
      ],
      'results_visibility' =>
       [
        'name' => 'results_visibility',
        'type' => 'string',
        'nullable' => false,
      ],
      'allow_revote' =>
       [
        'name' => 'allow_revote',
        'type' => 'boolean',
        'nullable' => false,
      ],
      'is_closed' =>
       [
        'name' => 'is_closed',
        'type' => 'boolean',
        'nullable' => false,
      ],
      'expires_at' =>
       [
        'name' => 'expires_at',
        'type' => 'string',
        'nullable' => true,
      ],
      'created_at' =>
       [
        'name' => 'created_at',
        'type' => 'string',
        'nullable' => false,
      ],
    ],
  ],
  'App\\Domain\\Entities\\PollOption' =>
   [
    'table' => 'poll_options',
    'primary_key' => 'id',
    'version' => null,
    'soft_delete' => null,
    'columns' =>
     [
      'id' =>
       [
        'name' => 'id',
        'type' => 'int',
        'nullable' => true,
      ],
      'poll_id' =>
       [
        'name' => 'poll_id',
        'type' => 'integer',
        'nullable' => false,
      ],
      'option_text' =>
       [
        'name' => 'option_text',
        'type' => 'string',
        'nullable' => false,
      ],
      'votes_count' =>
       [
        'name' => 'votes_count',
        'type' => 'integer',
        'nullable' => false,
      ],
    ],
  ],
  'App\\Domain\\Entities\\Post' =>
   [
    'table' => 'posts',
    'primary_key' => 'id',
    'version' => 'version',
    'soft_delete' => 'deleted_at',
    'columns' =>
     [
      'id' =>
       [
        'name' => 'id',
        'type' => 'int',
        'nullable' => true,
      ],
      'thread_id' =>
       [
        'name' => 'thread_id',
        'type' => 'integer',
        'nullable' => false,
      ],
      'user_id' =>
       [
        'name' => 'user_id',
        'type' => 'integer',
        'nullable' => false,
      ],
      'content' =>
       [
        'name' => 'content',
        'type' => 'string',
        'nullable' => false,
      ],
      'is_solution' =>
       [
        'name' => 'is_solution',
        'type' => 'boolean',
        'nullable' => false,
      ],
      'created_at' =>
       [
        'name' => 'created_at',
        'type' => 'string',
        'nullable' => false,
      ],
      'updated_at' =>
       [
        'name' => 'updated_at',
        'type' => 'string',
        'nullable' => false,
      ],
      'deleted_at' =>
       [
        'name' => 'deleted_at',
        'type' => 'string',
        'nullable' => true,
      ],
      'is_wiki' =>
       [
        'name' => 'is_wiki',
        'type' => 'boolean',
        'nullable' => false,
      ],
      'wiki_locked' =>
       [
        'name' => 'wiki_locked',
        'type' => 'boolean',
        'nullable' => false,
      ],
      'last_edited_by' =>
       [
        'name' => 'last_edited_by',
        'type' => 'int',
        'nullable' => true,
      ],
      'version' =>
       [
        'name' => 'version',
        'type' => 'int',
        'nullable' => false,
      ],
      'author_name' =>
       [
        'name' => 'author_name',
        'type' => 'string',
        'nullable' => true,
      ],
      'position' =>
       [
        'name' => 'position',
        'type' => 'int',
        'nullable' => false,
      ],
    ],
  ],
  'App\\Domain\\Entities\\PostRevision' =>
   [
    'table' => 'post_revisions',
    'primary_key' => 'id',
    'version' => null,
    'soft_delete' => null,
    'columns' =>
     [
      'id' =>
       [
        'name' => 'id',
        'type' => 'int',
        'nullable' => true,
      ],
      'post_id' =>
       [
        'name' => 'post_id',
        'type' => 'integer',
        'nullable' => false,
      ],
      'user_id' =>
       [
        'name' => 'user_id',
        'type' => 'integer',
        'nullable' => false,
      ],
      'old_content' =>
       [
        'name' => 'old_content',
        'type' => 'string',
        'nullable' => false,
      ],
      'new_content' =>
       [
        'name' => 'new_content',
        'type' => 'string',
        'nullable' => false,
      ],
      'edit_reason' =>
       [
        'name' => 'edit_reason',
        'type' => 'string',
        'nullable' => true,
      ],
      'created_at' =>
       [
        'name' => 'created_at',
        'type' => 'string',
        'nullable' => false,
      ],
    ],
  ],
  'App\\Domain\\Entities\\Tag' =>
   [
    'table' => 'tags',
    'primary_key' => 'id',
    'version' => null,
    'soft_delete' => null,
    'columns' =>
     [
      'id' =>
       [
        'name' => 'id',
        'type' => 'int',
        'nullable' => true,
      ],
      'name' =>
       [
        'name' => 'name',
        'type' => 'string',
        'nullable' => false,
      ],
      'slug' =>
       [
        'name' => 'slug',
        'type' => 'string',
        'nullable' => false,
      ],
      'color' =>
       [
        'name' => 'color',
        'type' => 'string',
        'nullable' => false,
      ],
      'icon' =>
       [
        'name' => 'icon',
        'type' => 'string',
        'nullable' => false,
      ],
      'thread_count' =>
       [
        'name' => 'thread_count',
        'type' => 'integer',
        'nullable' => false,
      ],
      'is_active' =>
       [
        'name' => 'is_active',
        'type' => 'boolean',
        'nullable' => false,
      ],
      'created_at' =>
       [
        'name' => 'created_at',
        'type' => 'string',
        'nullable' => false,
      ],
    ],
  ],
];
