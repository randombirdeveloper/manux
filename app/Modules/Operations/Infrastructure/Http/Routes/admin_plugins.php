<?php

declare(strict_types=1);

return array (
  'admin.plugins' => 
  array (
    'name' => 'admin.plugins',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminPluginController',
      1 => 'index',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.plugins',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/plugins',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'plugin.view',
    'plugin' => NULL,
  ),
  'admin.plugins.add' => 
  array (
    'name' => 'admin.plugins.add',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminPluginController',
      1 => 'add',
    ),
    'methods' => 
    array (
      0 => 'GET',
      1 => 'POST',
    ),
    'href' => 'routes.plugins_add',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/plugins/add',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'plugin.manage',
    'plugin' => NULL,
  ),
  'admin.plugins.store' => 
  array (
    'name' => 'admin.plugins.store',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminPluginController',
      1 => 'store',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.plugins_store',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/plugins',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'plugin.manage',
    'plugin' => NULL,
  ),
  'admin.plugins.edit' => 
  array (
    'name' => 'admin.plugins.edit',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminPluginController',
      1 => 'edit',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.plugins_edit',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/plugins/edit/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'plugin.manage',
    'plugin' => NULL,
  ),
  'admin.plugins.update' => 
  array (
    'name' => 'admin.plugins.update',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminPluginController',
      1 => 'update',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.plugins_update',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/plugins/update/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'plugin.manage',
    'plugin' => NULL,
  ),
  'admin.plugins.toggle' => 
  array (
    'name' => 'admin.plugins.toggle',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminPluginController',
      1 => 'toggle',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.plugins_toggle',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/plugins/toggle/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'plugin.manage',
    'plugin' => NULL,
  ),
  'admin.plugins.uninstall' => 
  array (
    'name' => 'admin.plugins.uninstall',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminPluginController',
      1 => 'uninstall',
    ),
    'methods' => 
    array (
      0 => 'DELETE',
    ),
    'href' => 'routes.plugins_uninstall',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/plugins/uninstall/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'plugin.manage',
    'plugin' => NULL,
  ),
  'admin.plugins.bulk' => 
  array (
    'name' => 'admin.plugins.bulk',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminPluginController',
      1 => 'bulkAction',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.plugins_bulk',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/plugins/bulk',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'plugin.manage',
    'plugin' => NULL,
  ),
);
