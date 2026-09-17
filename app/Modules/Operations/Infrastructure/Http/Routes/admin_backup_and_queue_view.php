<?php

declare(strict_types=1);

return array (
  'admin.queue' => 
  array (
    'name' => 'admin.queue',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminQueueController',
      1 => 'index',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.queue',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/queue',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => NULL,
  ),
  'admin.backups' => 
  array (
    'name' => 'admin.backups',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminBackupController',
      1 => 'index',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.backups',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/backups',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.backups',
    'plugin' => NULL,
  ),
  'admin.backups.add' => 
  array (
    'name' => 'admin.backups.add',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminBackupController',
      1 => 'add',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.backups_add',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/backups/add',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.backups',
    'plugin' => NULL,
  ),
  'admin.backups.store' => 
  array (
    'name' => 'admin.backups.store',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminBackupController',
      1 => 'store',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.backups_store',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/backups',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.backups',
    'plugin' => NULL,
  ),
  'admin.backups.download' => 
  array (
    'name' => 'admin.backups.download',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminBackupController',
      1 => 'download',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.backups_download',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/backups/download/{file}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.backups',
    'plugin' => NULL,
  ),
  'admin.backups.delete' => 
  array (
    'name' => 'admin.backups.delete',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminBackupController',
      1 => 'destroy',
    ),
    'methods' => 
    array (
      0 => 'DELETE',
    ),
    'href' => 'routes.backups_delete',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/backups/delete/{file}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.backups',
    'plugin' => NULL,
  ),
  'admin.backups.schedule' => 
  array (
    'name' => 'admin.backups.schedule',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminBackupController',
      1 => 'updateSchedule',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.backups_schedule',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/backups/schedule',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.backups',
    'plugin' => NULL,
  ),
);
