<?php

declare(strict_types=1);

return  [
  'admin.announcements' =>
   [
    'name' => 'admin.announcements',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminAnnouncementController',
      1 => 'index',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.announcements',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/announcements',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.settings',
    'plugin' => 'announcement',
  ],
  'admin.announcements.create' =>
   [
    'name' => 'admin.announcements.create',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminAnnouncementController',
      1 => 'create',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.announcements_create',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/announcements/create',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.settings',
    'plugin' => 'announcement',
  ],
  'admin.announcements.delete' =>
   [
    'name' => 'admin.announcements.delete',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminAnnouncementController',
      1 => 'delete',
    ],
    'methods' =>
     [
      0 => 'DELETE',
    ],
    'href' => 'routes.announcements_delete',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/announcements/delete/{id}',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.settings',
    'plugin' => 'announcement',
  ],
  'admin.announcements.bulk' =>
   [
    'name' => 'admin.announcements.bulk',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminAnnouncementController',
      1 => 'bulkAction',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.announcements_bulk',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/announcements/bulk',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.settings',
    'plugin' => 'announcement',
  ],
];
