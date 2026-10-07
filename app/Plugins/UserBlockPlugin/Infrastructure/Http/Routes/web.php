<?php

declare(strict_types=1);

return  [
  'admin.blocks.settings' =>
   [
    'name' => 'admin.blocks.settings',
    'callback' =>
     [
      0 => 'App\\Plugins\\UserBlockPlugin\\Controllers\\AdminBlockSettingsController',
      1 => 'index',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.admin_blocks_settings',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/blocks/settings',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.settings',
    'plugin' => 'user_block',
  ],
  'admin.blocks.settings.update' =>
   [
    'name' => 'admin.blocks.settings.update',
    'callback' =>
     [
      0 => 'App\\Plugins\\UserBlockPlugin\\Controllers\\AdminBlockSettingsController',
      1 => 'update',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.admin_blocks_settings_update',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/blocks/settings',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.settings',
    'plugin' => 'user_block',
  ],
];
