<?php

declare(strict_types=1);

return  [
  'admin.badges' =>
   [
    'name' => 'admin.badges',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminBadgeController',
      1 => 'index',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.badges',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/badges',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.settings',
    'plugin' => 'badge',
  ],
];
