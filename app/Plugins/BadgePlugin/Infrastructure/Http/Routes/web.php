<?php

declare(strict_types=1);

return array (
  'admin.badges' => 
  array (
    'name' => 'admin.badges',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminBadgeController',
      1 => 'index',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.badges',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/badges',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => 'badge',
  ),
);
