<?php

declare(strict_types=1);

return array (
  'admin.settings' => 
  array (
    'name' => 'admin.settings',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminSettingsController',
      1 => 'index',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.settings',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/settings',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'settings.view',
    'plugin' => NULL,
  ),
  'admin.settings.store' => 
  array (
    'name' => 'admin.settings.store',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminSettingsController',
      1 => 'store',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.settings',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/settings',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'settings.edit',
    'plugin' => NULL,
  ),
  'admin.security' => 
  array (
    'name' => 'admin.security',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminSecurityCenterController',
      1 => 'index',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.security',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/security',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => NULL,
  ),
  'admin.security.ban' => 
  array (
    'name' => 'admin.security.ban',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminSecurityCenterController',
      1 => 'ban',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.security_ban',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/security/ban',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => NULL,
  ),
  'admin.security.unban' => 
  array (
    'name' => 'admin.security.unban',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminSecurityCenterController',
      1 => 'unban',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.security_unban',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/security/unban/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => NULL,
  ),
);
