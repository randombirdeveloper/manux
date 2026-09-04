<?php

declare(strict_types=1);

return array (
  'admin.social' => 
  array (
    'name' => 'admin.social',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminSocialController',
      1 => 'index',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.social',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/social',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => 'social_media',
  ),
  'admin.social.add' => 
  array (
    'name' => 'admin.social.add',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminSocialController',
      1 => 'add',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.social_add',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/social/add',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'settings.edit',
    'plugin' => 'social_media',
  ),
  'admin.social.store' => 
  array (
    'name' => 'admin.social.store',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminSocialController',
      1 => 'store',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.social_store',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/social',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'settings.edit',
    'plugin' => 'social_media',
  ),
  'admin.social.edit' => 
  array (
    'name' => 'admin.social.edit',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminSocialController',
      1 => 'edit',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.social_edit',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/social/edit/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'settings.edit',
    'plugin' => 'social_media',
  ),
  'admin.social.update' => 
  array (
    'name' => 'admin.social.update',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminSocialController',
      1 => 'update',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.social_update',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/social/update/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'settings.edit',
    'plugin' => 'social_media',
  ),
  'admin.social.delete' => 
  array (
    'name' => 'admin.social.delete',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminSocialController',
      1 => 'destroy',
    ),
    'methods' => 
    array (
      0 => 'DELETE',
    ),
    'href' => 'routes.social_delete',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/social/delete/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'settings.edit',
    'plugin' => 'social_media',
  ),
  'admin.social.reorder' => 
  array (
    'name' => 'admin.social.reorder',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminSocialController',
      1 => 'reorder',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.social_reorder',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/social/reorder',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'settings.edit',
    'plugin' => 'social_media',
  ),
  'admin.social.reorder_ajax' => 
  array (
    'name' => 'admin.social.reorder_ajax',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminSocialController',
      1 => 'reorderAjax',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.social_reorder_ajax',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/social/reorder-ajax',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'settings.edit',
    'plugin' => 'social_media',
  ),
  'admin.social.bulk' => 
  array (
    'name' => 'admin.social.bulk',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminSocialController',
      1 => 'bulkAction',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.social_bulk',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/social/bulk',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'settings.edit',
    'plugin' => 'social_media',
  ),
);
