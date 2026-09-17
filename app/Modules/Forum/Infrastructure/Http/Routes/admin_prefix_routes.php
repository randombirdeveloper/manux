<?php

declare(strict_types=1);

return array (
  'admin.prefixes' => 
  array (
    'name' => 'admin.prefixes',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminPrefixController',
      1 => 'index',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.prefixes',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/prefixes',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'thread.create',
    'plugin' => NULL,
  ),
  'admin.prefixes.add' => 
  array (
    'name' => 'admin.prefixes.add',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminPrefixController',
      1 => 'add',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.prefixes_add',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/prefixes/add',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'thread.create',
    'plugin' => NULL,
  ),
  'admin.prefixes.store' => 
  array (
    'name' => 'admin.prefixes.store',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminPrefixController',
      1 => 'store',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.prefixes_store',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/prefixes',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'thread.create',
    'plugin' => NULL,
  ),
  'admin.prefixes.edit' => 
  array (
    'name' => 'admin.prefixes.edit',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminPrefixController',
      1 => 'edit',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.prefixes_edit',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/prefixes/edit/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'thread.create',
    'plugin' => NULL,
  ),
  'admin.prefixes.update' => 
  array (
    'name' => 'admin.prefixes.update',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminPrefixController',
      1 => 'update',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.prefixes_update',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/prefixes/update/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'thread.create',
    'plugin' => NULL,
  ),
  'admin.prefixes.delete' => 
  array (
    'name' => 'admin.prefixes.delete',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminPrefixController',
      1 => 'destroy',
    ),
    'methods' => 
    array (
      0 => 'DELETE',
    ),
    'href' => 'routes.prefixes_delete',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/prefixes/delete/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'thread.create',
    'plugin' => NULL,
  ),
  'admin.prefixes.bulk' => 
  array (
    'name' => 'admin.prefixes.bulk',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminPrefixController',
      1 => 'bulkAction',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.prefixes_bulk',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/prefixes/bulk',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'thread.create',
    'plugin' => NULL,
  ),
);
