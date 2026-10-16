<?php

declare(strict_types=1);

return  [
  'App\\Domain\\Entities\\Category' =>
   [
    'table' => 'categories',
    'primary_key' => 'id',
    'version' => null,
    'soft_delete' => 'deleted_at',
    'columns' =>
     [
      'id' =>
       [
        'name' => 'id',
        'type' => 'int',
        'nullable' => true,
      ],
      'stable_key' =>
       [
        'name' => 'stable_key',
        'type' => 'string',
        'nullable' => true,
      ],
      'section_key' =>
       [
        'name' => 'section_key',
        'type' => 'string',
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
      'description' =>
       [
        'name' => 'description',
        'type' => 'string',
        'nullable' => true,
      ],
      'parent_id' =>
       [
        'name' => 'parent_id',
        'type' => 'integer',
        'nullable' => true,
      ],
      'icon' =>
       [
        'name' => 'icon',
        'type' => 'string',
        'nullable' => true,
      ],
      'image' =>
       [
        'name' => 'image',
        'type' => 'string',
        'nullable' => true,
      ],
      'banner_image' =>
       [
        'name' => 'banner_image',
        'type' => 'string',
        'nullable' => true,
      ],
      'image_alt' =>
       [
        'name' => 'image_alt',
        'type' => 'string',
        'nullable' => true,
      ],
      'allowed_content_types' =>
       [
        'name' => 'allowed_content_types',
        'type' => 'string',
        'nullable' => false,
      ],
      'is_adult' =>
       [
        'name' => 'is_adult',
        'type' => 'boolean',
        'nullable' => false,
      ],
      'icon_type' =>
       [
        'name' => 'icon_type',
        'type' => 'string',
        'nullable' => false,
      ],
      'layout_type' =>
       [
        'name' => 'layout_type',
        'type' => 'string',
        'nullable' => false,
      ],
      'order_position' =>
       [
        'name' => 'order_position',
        'type' => 'integer',
        'nullable' => false,
      ],
      'access_type' =>
       [
        'name' => 'access_type',
        'type' => 'string',
        'nullable' => false,
      ],
      'is_active' =>
       [
        'name' => 'is_active',
        'type' => 'boolean',
        'nullable' => false,
      ],
      'is_popular' =>
       [
        'name' => 'is_popular',
        'type' => 'boolean',
        'nullable' => false,
      ],
      'show_on_homepage' =>
       [
        'name' => 'show_on_homepage',
        'type' => 'boolean',
        'nullable' => false,
      ],
      'homepage_order' =>
       [
        'name' => 'homepage_order',
        'type' => 'int',
        'nullable' => false,
      ],
      'homepage_variant' =>
       [
        'name' => 'homepage_variant',
        'type' => 'string',
        'nullable' => false,
      ],
      'homepage_label' =>
       [
        'name' => 'homepage_label',
        'type' => 'string',
        'nullable' => true,
      ],
      'auto_close_after_days' =>
       [
        'name' => 'auto_close_after_days',
        'type' => 'int',
        'nullable' => false,
      ],
      'node_type' =>
       [
        'name' => 'node_type',
        'type' => 'string',
        'nullable' => false,
      ],
      'link_url' =>
       [
        'name' => 'link_url',
        'type' => 'string',
        'nullable' => true,
      ],
      'threads_count' =>
       [
        'name' => 'threads_count',
        'type' => 'int',
        'nullable' => false,
      ],
      'posts_count' =>
       [
        'name' => 'posts_count',
        'type' => 'int',
        'nullable' => false,
      ],
      'last_thread_id' =>
       [
        'name' => 'last_thread_id',
        'type' => 'int',
        'nullable' => true,
      ],
      'last_thread_title' =>
       [
        'name' => 'last_thread_title',
        'type' => 'string',
        'nullable' => true,
      ],
      'last_thread_slug' =>
       [
        'name' => 'last_thread_slug',
        'type' => 'string',
        'nullable' => true,
      ],
      'last_post_id' =>
       [
        'name' => 'last_post_id',
        'type' => 'int',
        'nullable' => true,
      ],
      'last_post_at' =>
       [
        'name' => 'last_post_at',
        'type' => 'string',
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
    ],
  ],
  'App\\Domain\\Entities\\CategoryRoleAccess' =>
   [
    'table' => 'category_role_access',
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
      'category_id' =>
       [
        'name' => 'category_id',
        'type' => 'int',
        'nullable' => false,
      ],
      'role' =>
       [
        'name' => 'role',
        'type' => 'string',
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
  'App\\Domain\\Entities\\CategorySeoMetadata' =>
   [
    'table' => 'category_seo_metadata',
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
      'category_id' =>
       [
        'name' => 'category_id',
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
      'robots_control' =>
       [
        'name' => 'robots_control',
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
];
