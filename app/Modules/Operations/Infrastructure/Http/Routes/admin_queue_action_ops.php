<?php

declare(strict_types=1);

return array (
  'admin.queue.retry' => 
  array (
    'name' => 'admin.queue.retry',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminQueueController',
      1 => 'retry',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.queue_retry',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/queue/retry/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => NULL,
  ),
  'admin.queue.view' => 
  array (
    'name' => 'admin.queue.view',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminQueueController',
      1 => 'view',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.queue_view',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/queue/view/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => NULL,
  ),
  'admin.queue.bulk' => 
  array (
    'name' => 'admin.queue.bulk',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminQueueController',
      1 => 'bulkAction',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.queue_bulk',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/queue/bulk',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => NULL,
  ),
  'admin.queue.delete' => 
  array (
    'name' => 'admin.queue.delete',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminQueueController',
      1 => 'delete',
    ),
    'methods' => 
    array (
      0 => 'DELETE',
    ),
    'href' => 'routes.queue_delete',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/queue/delete/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => NULL,
  ),
  'admin.queue.purge' => 
  array (
    'name' => 'admin.queue.purge',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminQueueController',
      1 => 'purge',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.queue_purge',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/queue/purge',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => NULL,
  ),
  'admin.outbox' => 
  array (
    'name' => 'admin.outbox',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminOutboxController',
      1 => 'index',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.outbox',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/outbox',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.logs',
    'plugin' => NULL,
  ),
  'admin.outbox.retry' => 
  array (
    'name' => 'admin.outbox.retry',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminOutboxController',
      1 => 'retry',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.outbox_retry',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/outbox/retry/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.logs',
    'plugin' => NULL,
  ),
  'admin.outbox.purge' => 
  array (
    'name' => 'admin.outbox.purge',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminOutboxController',
      1 => 'purge',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.outbox_purge',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/outbox/purge',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.logs',
    'plugin' => NULL,
  ),
);
