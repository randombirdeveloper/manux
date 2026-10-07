<?php

declare(strict_types=1);

return  [
  'admin.topics' =>
   [
    'name' => 'admin.topics',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminTopicController',
      1 => 'index',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.topics',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/topics',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'thread.view',
    'plugin' => null,
  ],
  'admin.topics.add' =>
   [
    'name' => 'admin.topics.add',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminTopicController',
      1 => 'add',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.topics_add',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/topics/add',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'thread.create',
    'plugin' => null,
  ],
  'admin.topics.store' =>
   [
    'name' => 'admin.topics.store',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminTopicController',
      1 => 'store',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.topics_store',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/topics',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'thread.create',
    'plugin' => null,
  ],
  'admin.topics.edit' =>
   [
    'name' => 'admin.topics.edit',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminTopicController',
      1 => 'edit',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.topics_edit',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/topics/edit/{id}',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'thread.edit_any',
    'plugin' => null,
  ],
  'admin.topics.update' =>
   [
    'name' => 'admin.topics.update',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminTopicController',
      1 => 'update',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.topics_update',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/topics/update/{id}',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'thread.edit_any',
    'plugin' => null,
  ],
  'admin.topics.lock' =>
   [
    'name' => 'admin.topics.lock',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminTopicController',
      1 => 'lock',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.topics_lock',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/topics/lock/{id}',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'thread.lock',
    'plugin' => null,
  ],
  'admin.topics.unlock' =>
   [
    'name' => 'admin.topics.unlock',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminTopicController',
      1 => 'unlock',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.topics_unlock',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/topics/unlock/{id}',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'thread.lock',
    'plugin' => null,
  ],
  'admin.topics.delete' =>
   [
    'name' => 'admin.topics.delete',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminTopicController',
      1 => 'delete',
    ],
    'methods' =>
     [
      0 => 'DELETE',
    ],
    'href' => 'routes.topics_delete',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/topics/delete/{id}',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'thread.delete_any',
    'plugin' => null,
  ],
  'admin.topics.bulk' =>
   [
    'name' => 'admin.topics.bulk',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminTopicController',
      1 => 'bulkAction',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.topics_bulk',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/topics/bulk',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'thread.edit_any',
    'plugin' => null,
  ],
];
