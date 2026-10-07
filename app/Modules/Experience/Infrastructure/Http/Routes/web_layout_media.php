<?php

declare(strict_types=1);

return  [
  'admin.themes.layout' =>
   [
    'name' => 'admin.themes.layout',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminThemeController',
      1 => 'layout',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.themes_layout',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/themes/layout',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'theme.customize',
    'plugin' => null,
  ],
  'admin.themes.layout.preview' =>
   [
    'name' => 'admin.themes.layout.preview',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminThemeController',
      1 => 'previewLayout',
    ],
    'methods' =>
     [
      0 => 'GET',
      1 => 'POST',
    ],
    'href' => 'routes.themes_layout_preview',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/themes/layout/preview',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'theme.customize',
    'plugin' => null,
  ],
  'admin.themes.layout.update' =>
   [
    'name' => 'admin.themes.layout.update',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminThemeController',
      1 => 'updateLayout',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.themes_layout_update',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/themes/layout',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'theme.customize',
    'plugin' => null,
  ],
  'admin.media' =>
   [
    'name' => 'admin.media',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminMediaController',
      1 => 'index',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.media',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/media',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.settings',
    'plugin' => null,
  ],
  'admin.media.delete' =>
   [
    'name' => 'admin.media.delete',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminMediaController',
      1 => 'delete',
    ],
    'methods' =>
     [
      0 => 'DELETE',
    ],
    'href' => 'routes.media_delete',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/media/delete',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.settings',
    'plugin' => null,
  ],
  'admin.media.clean' =>
   [
    'name' => 'admin.media.clean',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminMediaController',
      1 => 'cleanOrphans',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.media_clean',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/media/clean',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.settings',
    'plugin' => null,
  ],
  'admin.media.presets' =>
   [
    'name' => 'admin.media.presets',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminMediaPresetController',
      1 => 'index',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.media_presets',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/media/presets',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.settings',
    'plugin' => null,
  ],
  'admin.media.presets.store' =>
   [
    'name' => 'admin.media.presets.store',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminMediaPresetController',
      1 => 'store',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.media_presets_store',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/media/presets/store',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.settings',
    'plugin' => null,
  ],
  'admin.media.presets.delete' =>
   [
    'name' => 'admin.media.presets.delete',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminMediaPresetController',
      1 => 'delete',
    ],
    'methods' =>
     [
      0 => 'DELETE',
    ],
    'href' => 'routes.media_presets_delete',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/media/presets/delete',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.settings',
    'plugin' => null,
  ],
  'admin.media.presets.toggle' =>
   [
    'name' => 'admin.media.presets.toggle',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminMediaPresetController',
      1 => 'toggle',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.media_presets_toggle',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/media/presets/toggle',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.settings',
    'plugin' => null,
  ],
];
