<?php

declare(strict_types=1);

return  [
  'admin.queue' =>
   [
    'name' => 'admin.queue',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminQueueController',
      1 => 'index',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.queue',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/queue',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.settings',
    'plugin' => null,
  ],
  'admin.backups' =>
   [
    'name' => 'admin.backups',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminBackupController',
      1 => 'index',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.backups',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/backups',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.backups',
    'plugin' => null,
  ],
  'admin.backups.add' =>
   [
    'name' => 'admin.backups.add',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminBackupController',
      1 => 'add',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.backups_add',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/backups/add',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.backups',
    'plugin' => null,
  ],
  'admin.backups.store' =>
   [
    'name' => 'admin.backups.store',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminBackupController',
      1 => 'store',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.backups_store',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/backups',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.backups',
    'plugin' => null,
  ],
  'admin.backups.download' =>
   [
    'name' => 'admin.backups.download',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminBackupController',
      1 => 'download',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.backups_download',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/backups/download/{file}',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.backups',
    'plugin' => null,
  ],
  'admin.backups.delete' =>
   [
    'name' => 'admin.backups.delete',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminBackupController',
      1 => 'destroy',
    ],
    'methods' =>
     [
      0 => 'DELETE',
    ],
    'href' => 'routes.backups_delete',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/backups/delete/{file}',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.backups',
    'plugin' => null,
  ],
  'admin.backups.schedule' =>
   [
    'name' => 'admin.backups.schedule',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminBackupController',
      1 => 'updateSchedule',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.backups_schedule',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/backups/schedule',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.backups',
    'plugin' => null,
  ],
];
