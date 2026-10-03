<?php

declare(strict_types=1);

return array (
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
        'last_post_at' =>
        array (
          'name' => 'last_post_at',
          'type' => 'string',
          'nullable' => true,
        ),
        'locked_at' =>
        array (
          'name' => 'locked_at',
          'type' => 'string',
          'nullable' => true,
        ),
        'lock_reason' =>
        array (
          'name' => 'lock_reason',
          'type' => 'string',
          'nullable' => true,
        ),
        'publication_status' =>
        array (
          'name' => 'publication_status',
          'type' => 'string',
          'nullable' => false,
        ),
        'publish_at' =>
        array (
          'name' => 'publish_at',
          'type' => 'string',
          'nullable' => true,
        ),
        'published_at' =>
        array (
          'name' => 'published_at',
          'type' => 'string',
          'nullable' => true,
        ),
        'rating_sum' =>
        array (
          'name' => 'rating_sum',
          'type' => 'int',
          'nullable' => false,
        ),
        'rating_count' =>
        array (
          'name' => 'rating_count',
          'type' => 'int',
          'nullable' => false,
        ),
        'bayesian_rating' =>
        array (
          'name' => 'bayesian_rating',
          'type' => 'float',
          'nullable' => false,
        ),
      ),
    ),
  'App\\Domain\\Entities\\ThreadRating' =>
  array (
    'table' => 'thread_ratings',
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
        'type' => 'string',
        'nullable' => false,
      ),
      'thread_id' =>
      array (
        'name' => 'thread_id',
        'type' => 'int',
        'nullable' => false,
      ),
      'user_id' =>
      array (
        'name' => 'user_id',
        'type' => 'int',
        'nullable' => false,
      ),
      'rating' =>
      array (
        'name' => 'rating',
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
  'App\\Domain\\Entities\\ThreadRedirect' =>
  array (
    'table' => 'thread_redirects',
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
        'type' => 'string',
        'nullable' => false,
      ),
      'source_thread_id' =>
      array (
        'name' => 'source_thread_id',
        'type' => 'integer',
        'nullable' => false,
      ),
      'target_thread_id' =>
      array (
        'name' => 'target_thread_id',
        'type' => 'integer',
        'nullable' => false,
      ),
      'reason' =>
      array (
        'name' => 'reason',
        'type' => 'string',
        'nullable' => false,
      ),
      'created_by' =>
      array (
        'name' => 'created_by',
        'type' => 'int',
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
      'level' =>
      array (
        'name' => 'level',
        'type' => 'string',
        'nullable' => false,
      ),
      'created_at' =>
      array (
        'name' => 'created_at',
        'type' => 'string',
        'nullable' => false,
      ),
      'tenant_id' =>
      array (
        'name' => 'tenant_id',
        'type' => 'string',
        'nullable' => true,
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
);
