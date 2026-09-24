<?php

declare(strict_types=1);

return array (
  'admin.login_appearance.index' => 
  array (
    'name' => 'admin.login_appearance.index',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminLoginAppearanceController',
      1 => 'index',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.login_appearance',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/themes/login-appearance',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'theme.customize',
    'plugin' => NULL,
  ),
  'admin.login_appearance.update' => 
  array (
    'name' => 'admin.login_appearance.update',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminLoginAppearanceController',
      1 => 'update',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.login_appearance_update',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/themes/login-appearance',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'theme.customize',
    'plugin' => NULL,
  ),
  'admin.login_appearance.reset' => 
  array (
    'name' => 'admin.login_appearance.reset',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminLoginAppearanceController',
      1 => 'reset',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.login_appearance_reset',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/themes/login-appearance/reset',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'theme.customize',
    'plugin' => NULL,
  ),
  'admin.login_appearance.upload_poster' => 
  array (
    'name' => 'admin.login_appearance.upload_poster',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminLoginAppearanceController',
      1 => 'uploadPoster',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.login_appearance_upload',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/themes/login-appearance/upload-poster',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'theme.customize',
    'plugin' => NULL,
  ),
  'admin.login_appearance.delete_poster' => 
  array (
    'name' => 'admin.login_appearance.delete_poster',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminLoginAppearanceController',
      1 => 'deletePoster',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.login_appearance_delete',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/themes/login-appearance/delete-poster',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'theme.customize',
    'plugin' => NULL,
  ),
  'admin.login_appearance.preview' => 
  array (
    'name' => 'admin.login_appearance.preview',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminLoginAppearanceController',
      1 => 'preview',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.login_appearance_preview',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/themes/login-appearance/preview',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'theme.customize',
    'plugin' => NULL,
  ),
);
