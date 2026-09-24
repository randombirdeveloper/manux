<?php

declare(strict_types=1);

return array (
  'admin.blocks.settings' => 
  array (
    'name' => 'admin.blocks.settings',
    'callback' => 
    array (
      0 => 'App\\Plugins\\UserBlockPlugin\\Controllers\\AdminBlockSettingsController',
      1 => 'index',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.admin_blocks_settings',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/blocks/settings',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => 'user_block',
  ),
  'admin.blocks.settings.update' => 
  array (
    'name' => 'admin.blocks.settings.update',
    'callback' => 
    array (
      0 => 'App\\Plugins\\UserBlockPlugin\\Controllers\\AdminBlockSettingsController',
      1 => 'update',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.admin_blocks_settings_update',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/blocks/settings',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => 'user_block',
  ),
);
