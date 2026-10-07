<?php

declare(strict_types=1);

return  [
  'admin.honeypot' =>
   [
    'name' => 'admin.honeypot',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminHoneypotController',
      1 => 'index',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.honeypot',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/honeypot',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.settings',
    'plugin' => 'honeypot',
  ],
];
