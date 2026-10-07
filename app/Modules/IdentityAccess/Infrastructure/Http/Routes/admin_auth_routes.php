<?php

declare(strict_types=1);

return  [
  'admin.login' =>
   [
    'name' => 'admin.login',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminAuthController',
      1 => 'showLogin',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.admin_login',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/login',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => null,
    'plugin' => null,
  ],
  'admin.login.post' =>
   [
    'name' => 'admin.login.post',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminAuthController',
      1 => 'login',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.admin_login_post',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/login',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => null,
    'plugin' => null,
  ],
  'admin.logout' =>
   [
    'name' => 'admin.logout',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminAuthController',
      1 => 'logout',
    ],
    'methods' =>
     [
      0 => 'GET',
      1 => 'POST',
    ],
    'href' => 'routes.admin_logout',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/logout',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => null,
    'plugin' => null,
  ],
  'admin.password.request' =>
   [
    'name' => 'admin.password.request',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminAuthController',
      1 => 'showForgotPassword',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.admin_forgot_password',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/forgot-password',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => null,
    'plugin' => null,
  ],
  'admin.password.email' =>
   [
    'name' => 'admin.password.email',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminAuthController',
      1 => 'forgotPassword',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.admin_forgot_password_post',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/forgot-password',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => null,
    'plugin' => null,
  ],
];
