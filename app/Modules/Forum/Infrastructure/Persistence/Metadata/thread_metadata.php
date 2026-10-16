<?php

declare(strict_types=1);

return  [
  'App\\Domain\\Entities\\Thread' =>
   [
    'table' => 'threads',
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
      'category_id' =>
       [
        'name' => 'category_id',
        'type' => 'integer',
        'nullable' => false,
      ],
      'user_id' =>
       [
        'name' => 'user_id',
        'type' => 'integer',
        'nullable' => false,
      ],
      'title' =>
       [
        'name' => 'title',
        'type' => 'string',
        'nullable' => false,
      ],
      'slug' =>
       [
        'name' => 'slug',
        'type' => 'string',
        'nullable' => false,
      ],
      'content' =>
       [
        'name' => 'content',
        'type' => 'text',
        'nullable' => true,
      ],
      'is_locked' =>
       [
        'name' => 'is_locked',
        'type' => 'boolean',
        'nullable' => false,
      ],
      'is_pinned' =>
       [
        'name' => 'is_pinned',
        'type' => 'boolean',
        'nullable' => false,
      ],
      'views' =>
       [
        'name' => 'views',
        'type' => 'integer',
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
      'prefix_id' =>
       [
        'name' => 'prefix_id',
        'type' => 'int',
        'nullable' => true,
      ],
      'version' =>
       [
        'name' => 'version',
        'type' => 'int',
        'nullable' => false,
      ],
        'is_private' =>
         [
          'name' => 'is_private',
          'type' => 'boolean',
          'nullable' => false,
        ],
        'participants' =>
         [
          'name' => 'participants',
          'type' => 'string',
          'nullable' => true,
        ],
        'last_post_at' =>
         [
          'name' => 'last_post_at',
          'type' => 'string',
          'nullable' => true,
        ],
        'locked_at' =>
         [
          'name' => 'locked_at',
          'type' => 'string',
          'nullable' => true,
        ],
        'lock_reason' =>
         [
          'name' => 'lock_reason',
          'type' => 'string',
          'nullable' => true,
        ],
        'publication_status' =>
         [
          'name' => 'publication_status',
          'type' => 'string',
          'nullable' => false,
        ],
        'publish_at' =>
         [
          'name' => 'publish_at',
          'type' => 'string',
          'nullable' => true,
        ],
        'published_at' =>
         [
          'name' => 'published_at',
          'type' => 'string',
          'nullable' => true,
        ],
        'rating_sum' =>
         [
          'name' => 'rating_sum',
          'type' => 'int',
          'nullable' => false,
        ],
        'rating_count' =>
         [
          'name' => 'rating_count',
          'type' => 'int',
          'nullable' => false,
        ],
        'bayesian_rating' =>
         [
          'name' => 'bayesian_rating',
          'type' => 'float',
          'nullable' => false,
        ],
        'reply_count' =>
         [
          'name' => 'reply_count',
          'type' => 'int',
          'nullable' => false,
        ],
        'is_solved' =>
         [
          'name' => 'is_solved',
          'type' => 'boolean',
          'nullable' => false,
        ],
        'solution_post_id' =>
         [
          'name' => 'solution_post_id',
          'type' => 'int',
          'nullable' => true,
        ],
        'thread_type' =>
         [
          'name' => 'thread_type',
          'type' => 'string',
          'nullable' => false,
        ],
        'suggestion_votes' =>
         [
          'name' => 'suggestion_votes',
          'type' => 'int',
          'nullable' => false,
        ],
        'suggestion_status' =>
         [
          'name' => 'suggestion_status',
          'type' => 'string',
          'nullable' => false,
        ],
        'custom_fields' =>
         [
          'name' => 'custom_fields',
          'type' => 'text',
          'nullable' => true,
        ],
        'first_post_id' =>
         [
          'name' => 'first_post_id',
          'type' => 'int',
          'nullable' => true,
        ],
        'last_post_id' =>
         [
          'name' => 'last_post_id',
          'type' => 'int',
          'nullable' => true,
        ],
        'last_post_user_id' =>
         [
          'name' => 'last_post_user_id',
          'type' => 'int',
          'nullable' => true,
        ],
        'last_post_username' =>
         [
          'name' => 'last_post_username',
          'type' => 'string',
          'nullable' => true,
        ],
      ],
    ],
  'App\\Domain\\Entities\\ThreadRating' =>
   [
    'table' => 'thread_ratings',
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
        'type' => 'string',
        'nullable' => false,
      ],
      'thread_id' =>
       [
        'name' => 'thread_id',
        'type' => 'int',
        'nullable' => false,
      ],
      'user_id' =>
       [
        'name' => 'user_id',
        'type' => 'int',
        'nullable' => false,
      ],
      'rating' =>
       [
        'name' => 'rating',
        'type' => 'int',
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
    ],
  ],
  'App\\Domain\\Entities\\ThreadRedirect' =>
   [
    'table' => 'thread_redirects',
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
        'type' => 'string',
        'nullable' => false,
      ],
      'source_thread_id' =>
       [
        'name' => 'source_thread_id',
        'type' => 'integer',
        'nullable' => false,
      ],
      'target_thread_id' =>
       [
        'name' => 'target_thread_id',
        'type' => 'integer',
        'nullable' => false,
      ],
      'reason' =>
       [
        'name' => 'reason',
        'type' => 'string',
        'nullable' => false,
      ],
      'created_by' =>
       [
        'name' => 'created_by',
        'type' => 'int',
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
  'App\\Domain\\Entities\\ThreadPrefix' =>
   [
    'table' => 'thread_prefixes',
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
      'bg_color' =>
       [
        'name' => 'bg_color',
        'type' => 'string',
        'nullable' => false,
      ],
      'text_color' =>
       [
        'name' => 'text_color',
        'type' => 'string',
        'nullable' => false,
      ],
      'icon' =>
       [
        'name' => 'icon',
        'type' => 'string',
        'nullable' => true,
      ],
      'css_class' =>
       [
        'name' => 'css_class',
        'type' => 'string',
        'nullable' => true,
      ],
      'is_active' =>
       [
        'name' => 'is_active',
        'type' => 'bool',
        'nullable' => false,
      ],
      'auto_lock' =>
       [
        'name' => 'auto_lock',
        'type' => 'bool',
        'nullable' => false,
      ],
      'auto_pin' =>
       [
        'name' => 'auto_pin',
        'type' => 'bool',
        'nullable' => false,
      ],
      'order_num' =>
       [
        'name' => 'order_num',
        'type' => 'int',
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
    ],
  ],
  'App\\Domain\\Entities\\ThreadSeoMetadata' =>
   [
    'table' => 'thread_seo_metadata',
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
      'thread_id' =>
       [
        'name' => 'thread_id',
        'type' => 'int',
        'nullable' => false,
      ],
      'meta_title' =>
       [
        'name' => 'meta_title',
        'type' => 'string',
        'nullable' => true,
      ],
      'meta_description' =>
       [
        'name' => 'meta_description',
        'type' => 'string',
        'nullable' => true,
      ],
      'meta_keywords' =>
       [
        'name' => 'meta_keywords',
        'type' => 'string',
        'nullable' => true,
      ],
      'canonical_url' =>
       [
        'name' => 'canonical_url',
        'type' => 'string',
        'nullable' => true,
      ],
      'og_image' =>
       [
        'name' => 'og_image',
        'type' => 'string',
        'nullable' => true,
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
    ],
  ],
  'App\\Domain\\Entities\\ThreadSubscription' =>
   [
    'table' => 'thread_subscriptions',
    'primary_key' => null,
    'version' => null,
    'soft_delete' => null,
    'columns' =>
     [
      'user_id' =>
       [
        'name' => 'user_id',
        'type' => 'integer',
        'nullable' => false,
      ],
      'thread_id' =>
       [
        'name' => 'thread_id',
        'type' => 'integer',
        'nullable' => false,
      ],
      'level' =>
       [
        'name' => 'level',
        'type' => 'string',
        'nullable' => false,
      ],
      'created_at' =>
       [
        'name' => 'created_at',
        'type' => 'string',
        'nullable' => false,
      ],
      'tenant_id' =>
       [
        'name' => 'tenant_id',
        'type' => 'string',
        'nullable' => true,
      ],
    ],
  ],
  'App\\Domain\\Entities\\ThreadTag' =>
   [
    'table' => 'thread_tags',
    'primary_key' => null,
    'version' => null,
    'soft_delete' => null,
    'columns' =>
     [
      'thread_id' =>
       [
        'name' => 'thread_id',
        'type' => 'integer',
        'nullable' => false,
      ],
      'tag_id' =>
       [
        'name' => 'tag_id',
        'type' => 'integer',
        'nullable' => false,
      ],
    ],
  ],
  'App\\Domain\\Entities\\ReadPosition' =>
   [
    'table' => 'read_positions',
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
      'user_id' =>
       [
        'name' => 'user_id',
        'type' => 'integer',
        'nullable' => false,
      ],
      'thread_id' =>
       [
        'name' => 'thread_id',
        'type' => 'integer',
        'nullable' => false,
      ],
      'tenant_id' =>
       [
        'name' => 'tenant_id',
        'type' => 'string',
        'nullable' => false,
      ],
      'last_read_post_id' =>
       [
        'name' => 'last_read_post_id',
        'type' => 'integer',
        'nullable' => false,
      ],
      'updated_at' =>
       [
        'name' => 'updated_at',
        'type' => 'string',
        'nullable' => false,
      ],
    ],
  ],
  'App\\Domain\\Entities\\CategoryReadPosition' =>
   [
    'table' => 'category_read_positions',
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
      'user_id' =>
       [
        'name' => 'user_id',
        'type' => 'integer',
        'nullable' => false,
      ],
      'category_id' =>
       [
        'name' => 'category_id',
        'type' => 'integer',
        'nullable' => false,
      ],
      'tenant_id' =>
       [
        'name' => 'tenant_id',
        'type' => 'string',
        'nullable' => false,
      ],
      'last_read_at' =>
       [
        'name' => 'last_read_at',
        'type' => 'string',
        'nullable' => false,
      ],
    ],
  ],
];
