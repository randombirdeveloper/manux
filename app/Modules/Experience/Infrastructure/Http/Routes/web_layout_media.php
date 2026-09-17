<?php

declare(strict_types=1);

return array (
  'admin.themes.layout' => 
  array (
    'name' => 'admin.themes.layout',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminThemeController',
      1 => 'layout',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.themes_layout',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/themes/layout',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'theme.customize',
    'plugin' => NULL,
  ),
  'admin.themes.layout.preview' => 
  array (
    'name' => 'admin.themes.layout.preview',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminThemeController',
      1 => 'previewLayout',
    ),
    'methods' => 
    array (
      0 => 'GET',
      1 => 'POST',
    ),
    'href' => 'routes.themes_layout_preview',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/themes/layout/preview',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'theme.customize',
    'plugin' => NULL,
  ),
  'admin.themes.layout.update' => 
  array (
    'name' => 'admin.themes.layout.update',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminThemeController',
      1 => 'updateLayout',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.themes_layout_update',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/themes/layout',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'theme.customize',
    'plugin' => NULL,
  ),
  'admin.media' => 
  array (
    'name' => 'admin.media',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminMediaController',
      1 => 'index',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.media',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/media',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => NULL,
  ),
  'admin.media.delete' => 
  array (
    'name' => 'admin.media.delete',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminMediaController',
      1 => 'delete',
    ),
    'methods' => 
    array (
      0 => 'DELETE',
    ),
    'href' => 'routes.media_delete',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/media/delete',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => NULL,
  ),
  'admin.media.clean' => 
  array (
    'name' => 'admin.media.clean',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminMediaController',
      1 => 'cleanOrphans',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.media_clean',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/media/clean',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => NULL,
  ),
);
