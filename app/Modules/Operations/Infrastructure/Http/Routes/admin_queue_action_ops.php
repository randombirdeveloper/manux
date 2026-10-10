<?php

declare(strict_types=1);

return  [
  'admin.queue.retry' =>
   [
    'name' => 'admin.queue.retry',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminQueueController',
      1 => 'retry',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.queue_retry',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/queue/retry/{id}',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.settings',
    'plugin' => null,
  ],
  'admin.queue.view' =>
   [
    'name' => 'admin.queue.view',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminQueueController',
      1 => 'view',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.queue_view',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/queue/view/{id}',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.settings',
    'plugin' => null,
  ],
  'admin.queue.bulk' =>
   [
    'name' => 'admin.queue.bulk',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminQueueController',
      1 => 'bulkAction',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.queue_bulk',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/queue/bulk',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.settings',
    'plugin' => null,
  ],
  'admin.queue.delete' =>
   [
    'name' => 'admin.queue.delete',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminQueueController',
      1 => 'delete',
    ],
    'methods' =>
     [
      0 => 'DELETE',
    ],
    'href' => 'routes.queue_delete',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/queue/delete/{id}',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.settings',
    'plugin' => null,
  ],
  'admin.queue.purge' =>
   [
    'name' => 'admin.queue.purge',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminQueueController',
      1 => 'purge',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.queue_purge',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/queue/purge',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.settings',
    'plugin' => null,
  ],
  'admin.outbox' =>
   [
    'name' => 'admin.outbox',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminOutboxController',
      1 => 'index',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.outbox',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/outbox',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.logs',
    'plugin' => null,
  ],
  'admin.outbox.retry' =>
   [
    'name' => 'admin.outbox.retry',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminOutboxController',
      1 => 'retry',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.outbox_retry',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/outbox/retry/{id}',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.logs',
    'plugin' => null,
  ],
  'admin.outbox.purge' =>
   [
    'name' => 'admin.outbox.purge',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminOutboxController',
      1 => 'purge',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.outbox_purge',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/outbox/purge',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.logs',
    'plugin' => null,
  ],
  'admin.outbox.dead_letter' =>
   [
    'name' => 'admin.outbox.dead_letter',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminOutboxController',
      1 => 'deadLetter',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.outbox_dead_letter',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/outbox/dead-letter',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.logs',
    'plugin' => null,
  ],
  'admin.outbox.dead_letter.retry' =>
   [
    'name' => 'admin.outbox.dead_letter.retry',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminOutboxController',
      1 => 'retryDeadLetter',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.outbox_dead_letter_retry',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/outbox/dead-letter/retry/{id}',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.logs',
    'plugin' => null,
  ],
  'admin.outbox.dead_letter.retry_all' =>
   [
    'name' => 'admin.outbox.dead_letter.retry_all',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminOutboxController',
      1 => 'retryAllDeadLetter',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.outbox_dead_letter_retry_all',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/outbox/dead-letter/retry-all',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.logs',
    'plugin' => null,
  ],
  'admin.outbox.dead_letter.delete' =>
   [
    'name' => 'admin.outbox.dead_letter.delete',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminOutboxController',
      1 => 'deleteDeadLetter',
    ],
    'methods' =>
     [
      0 => 'DELETE',
    ],
    'href' => 'routes.outbox_dead_letter_delete',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/outbox/dead-letter/delete/{id}',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.logs',
    'plugin' => null,
  ],
];
