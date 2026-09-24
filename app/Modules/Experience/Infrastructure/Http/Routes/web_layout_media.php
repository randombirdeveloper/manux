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
  'admin.media.presets' => 
  array (
    'name' => 'admin.media.presets',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminMediaPresetController',
      1 => 'index',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.media_presets',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/media/presets',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => NULL,
  ),
  'admin.media.presets.store' => 
  array (
    'name' => 'admin.media.presets.store',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminMediaPresetController',
      1 => 'store',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.media_presets_store',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/media/presets/store',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => NULL,
  ),
  'admin.media.presets.delete' => 
  array (
    'name' => 'admin.media.presets.delete',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminMediaPresetController',
      1 => 'delete',
    ),
    'methods' => 
    array (
      0 => 'DELETE',
    ),
    'href' => 'routes.media_presets_delete',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/media/presets/delete',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => NULL,
  ),
  'admin.media.presets.toggle' => 
  array (
    'name' => 'admin.media.presets.toggle',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminMediaPresetController',
      1 => 'toggle',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.media_presets_toggle',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/media/presets/toggle',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => NULL,
  ),
);
