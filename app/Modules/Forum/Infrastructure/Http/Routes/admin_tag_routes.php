<?php

declare(strict_types=1);

return array (
  'admin.tags' => 
  array (
    'name' => 'admin.tags',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminTagController',
      1 => 'index',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.tags',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/tags',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'category.view',
    'plugin' => NULL,
  ),
  'admin.tags.add' => 
  array (
    'name' => 'admin.tags.add',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminTagController',
      1 => 'add',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.tags_add',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/tags/add',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'category.create',
    'plugin' => NULL,
  ),
  'admin.tags.store' => 
  array (
    'name' => 'admin.tags.store',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminTagController',
      1 => 'store',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.tags_store',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/tags',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'category.create',
    'plugin' => NULL,
  ),
  'admin.tags.edit' => 
  array (
    'name' => 'admin.tags.edit',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminTagController',
      1 => 'edit',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.tags_edit',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/tags/edit/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'category.edit',
    'plugin' => NULL,
  ),
  'admin.tags.update' => 
  array (
    'name' => 'admin.tags.update',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminTagController',
      1 => 'update',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.tags_update',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/tags/update/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'category.edit',
    'plugin' => NULL,
  ),
  'admin.tags.delete' => 
  array (
    'name' => 'admin.tags.delete',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminTagController',
      1 => 'delete',
    ),
    'methods' => 
    array (
      0 => 'DELETE',
    ),
    'href' => 'routes.tags_delete',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/tags/delete/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'category.delete',
    'plugin' => NULL,
  ),
  'admin.tags.bulk' => 
  array (
    'name' => 'admin.tags.bulk',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminTagController',
      1 => 'bulkAction',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.tags_bulk',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/tags/bulk',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'category.delete',
    'plugin' => NULL,
  ),
);
