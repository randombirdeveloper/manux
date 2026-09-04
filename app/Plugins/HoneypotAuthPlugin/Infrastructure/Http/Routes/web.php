<?php

declare(strict_types=1);

return array (
  'admin.honeypot' => 
  array (
    'name' => 'admin.honeypot',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminHoneypotController',
      1 => 'index',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.honeypot',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/honeypot',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => 'honeypot',
  ),
);
