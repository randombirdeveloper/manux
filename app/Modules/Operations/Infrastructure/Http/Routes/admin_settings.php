<?php

declare(strict_types=1);

return  [
  'admin.settings' =>
   [
    'name' => 'admin.settings',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminSettingsController',
      1 => 'index',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.settings',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/settings',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'settings.view',
    'plugin' => null,
  ],
  'admin.settings.store' =>
   [
    'name' => 'admin.settings.store',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminSettingsController',
      1 => 'store',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.settings',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/settings',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'settings.edit',
    'plugin' => null,
  ],
  'admin.security' =>
   [
    'name' => 'admin.security',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminSecurityCenterController',
      1 => 'index',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.security',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/security',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.settings',
    'plugin' => null,
  ],
  'admin.security.ban' =>
   [
    'name' => 'admin.security.ban',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminSecurityCenterController',
      1 => 'ban',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.security_ban',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/security/ban',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.settings',
    'plugin' => null,
  ],
  'admin.security.unban' =>
   [
    'name' => 'admin.security.unban',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminSecurityCenterController',
      1 => 'unban',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.security_unban',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/security/unban/{id}',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.settings',
    'plugin' => null,
  ],
];
