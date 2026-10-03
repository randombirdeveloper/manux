<?php

declare(strict_types=1);

return array (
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
      'auto_close_after_days' =>
      array (
        'name' => 'auto_close_after_days',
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
);
