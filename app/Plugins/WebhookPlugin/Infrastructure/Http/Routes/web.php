<?php

declare(strict_types=1);

return  [
  'admin.webhooks' =>
   [
    'name' => 'admin.webhooks',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminWebhookController',
      1 => 'index',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.webhooks',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/webhooks',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.settings',
    'plugin' => 'webhook',
  ],
  'admin.webhooks.add' =>
   [
    'name' => 'admin.webhooks.add',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminWebhookController',
      1 => 'add',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.webhooks_add',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/webhooks/add',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.settings',
    'plugin' => 'webhook',
  ],
  'admin.webhooks.store' =>
   [
    'name' => 'admin.webhooks.store',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminWebhookController',
      1 => 'store',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.webhooks_store',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/webhooks',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.settings',
    'plugin' => 'webhook',
  ],
  'admin.webhooks.edit' =>
   [
    'name' => 'admin.webhooks.edit',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminWebhookController',
      1 => 'edit',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.webhooks_edit',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/webhooks/edit/{id}',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.settings',
    'plugin' => 'webhook',
  ],
  'admin.webhooks.update' =>
   [
    'name' => 'admin.webhooks.update',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminWebhookController',
      1 => 'update',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.webhooks_update',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/webhooks/update/{id}',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.settings',
    'plugin' => 'webhook',
  ],
  'admin.webhooks.delete' =>
   [
    'name' => 'admin.webhooks.delete',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminWebhookController',
      1 => 'destroy',
    ],
    'methods' =>
     [
      0 => 'DELETE',
    ],
    'href' => 'routes.webhooks_delete',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/webhooks/delete/{id}',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.settings',
    'plugin' => 'webhook',
  ],
  'admin.webhooks.bulk' =>
   [
    'name' => 'admin.webhooks.bulk',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminWebhookController',
      1 => 'bulkAction',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.webhooks_bulk',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/webhooks/bulk',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.settings',
    'plugin' => 'webhook',
  ],
  'admin.webhooks.test' =>
   [
    'name' => 'admin.webhooks.test',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminWebhookController',
      1 => 'test',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.webhooks_test',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/webhooks/test/{id}',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.settings',
    'plugin' => 'webhook',
  ],
];
