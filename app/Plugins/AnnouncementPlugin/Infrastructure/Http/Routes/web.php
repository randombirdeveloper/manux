<?php

declare(strict_types=1);

return array (
  'admin.announcements' => 
  array (
    'name' => 'admin.announcements',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminAnnouncementController',
      1 => 'index',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.announcements',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/announcements',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => 'announcement',
  ),
  'admin.announcements.create' => 
  array (
    'name' => 'admin.announcements.create',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminAnnouncementController',
      1 => 'create',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.announcements_create',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/announcements/create',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => 'announcement',
  ),
  'admin.announcements.delete' => 
  array (
    'name' => 'admin.announcements.delete',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminAnnouncementController',
      1 => 'delete',
    ),
    'methods' => 
    array (
      0 => 'DELETE',
    ),
    'href' => 'routes.announcements_delete',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/announcements/delete/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => 'announcement',
  ),
  'admin.announcements.bulk' => 
  array (
    'name' => 'admin.announcements.bulk',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminAnnouncementController',
      1 => 'bulkAction',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.announcements_bulk',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/announcements/bulk',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => 'announcement',
  ),
);
