<?php

declare(strict_types=1);

return array (
  'admin.login' => 
  array (
    'name' => 'admin.login',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminAuthController',
      1 => 'showLogin',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.admin_login',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/login',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => NULL,
    'plugin' => NULL,
  ),
  'admin.login.post' => 
  array (
    'name' => 'admin.login.post',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminAuthController',
      1 => 'login',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.admin_login_post',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/login',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => NULL,
    'plugin' => NULL,
  ),
  'admin.logout' => 
  array (
    'name' => 'admin.logout',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminAuthController',
      1 => 'logout',
    ),
    'methods' => 
    array (
      0 => 'GET',
      1 => 'POST',
    ),
    'href' => 'routes.admin_logout',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/logout',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => NULL,
    'plugin' => NULL,
  ),
  'admin.password.request' => 
  array (
    'name' => 'admin.password.request',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminAuthController',
      1 => 'showForgotPassword',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.admin_forgot_password',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/forgot-password',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => NULL,
    'plugin' => NULL,
  ),
  'admin.password.email' => 
  array (
    'name' => 'admin.password.email',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminAuthController',
      1 => 'forgotPassword',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.admin_forgot_password_post',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/forgot-password',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => NULL,
    'plugin' => NULL,
  ),
);
