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
      'auto_close_after_days' =>
       [
        'name' => 'auto_close_after_days',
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
