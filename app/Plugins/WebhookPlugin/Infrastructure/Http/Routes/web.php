<?php

declare(strict_types=1);

return array (
  'admin.webhooks' => 
  array (
    'name' => 'admin.webhooks',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminWebhookController',
      1 => 'index',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.webhooks',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/webhooks',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => 'webhook',
  ),
  'admin.webhooks.add' => 
  array (
    'name' => 'admin.webhooks.add',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminWebhookController',
      1 => 'add',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.webhooks_add',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/webhooks/add',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => 'webhook',
  ),
  'admin.webhooks.store' => 
  array (
    'name' => 'admin.webhooks.store',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminWebhookController',
      1 => 'store',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.webhooks_store',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/webhooks',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => 'webhook',
  ),
  'admin.webhooks.edit' => 
  array (
    'name' => 'admin.webhooks.edit',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminWebhookController',
      1 => 'edit',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.webhooks_edit',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/webhooks/edit/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => 'webhook',
  ),
  'admin.webhooks.update' => 
  array (
    'name' => 'admin.webhooks.update',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminWebhookController',
      1 => 'update',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.webhooks_update',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/webhooks/update/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => 'webhook',
  ),
  'admin.webhooks.delete' => 
  array (
    'name' => 'admin.webhooks.delete',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminWebhookController',
      1 => 'destroy',
    ),
    'methods' => 
    array (
      0 => 'DELETE',
    ),
    'href' => 'routes.webhooks_delete',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/webhooks/delete/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => 'webhook',
  ),
  'admin.webhooks.bulk' => 
  array (
    'name' => 'admin.webhooks.bulk',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminWebhookController',
      1 => 'bulkAction',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.webhooks_bulk',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/webhooks/bulk',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => 'webhook',
  ),
  'admin.webhooks.test' => 
  array (
    'name' => 'admin.webhooks.test',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminWebhookController',
      1 => 'test',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.webhooks_test',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/webhooks/test/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => 'webhook',
  ),
);
