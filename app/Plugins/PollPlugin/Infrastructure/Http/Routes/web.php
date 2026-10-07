<?php

declare(strict_types=1);

return  [
  'admin.polls' =>
   [
    'name' => 'admin.polls',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminPollController',
      1 => 'index',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.polls',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/polls',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.settings',
    'plugin' => 'poll',
  ],
  'admin.polls.add' =>
   [
    'name' => 'admin.polls.add',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminPollController',
      1 => 'add',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.polls_add',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/polls/add',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'thread.create',
    'plugin' => 'poll',
  ],
  'admin.polls.store' =>
   [
    'name' => 'admin.polls.store',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminPollController',
      1 => 'store',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.polls_store',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/polls',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'thread.create',
    'plugin' => 'poll',
  ],
  'admin.polls.edit' =>
   [
    'name' => 'admin.polls.edit',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminPollController',
      1 => 'edit',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.polls_edit',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/polls/edit/{id}',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'thread.edit_any',
    'plugin' => 'poll',
  ],
  'admin.polls.update' =>
   [
    'name' => 'admin.polls.update',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminPollController',
      1 => 'update',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.polls_update',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/polls/update/{id}',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'thread.edit_any',
    'plugin' => 'poll',
  ],
  'admin.polls.delete' =>
   [
    'name' => 'admin.polls.delete',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminPollController',
      1 => 'destroy',
    ],
    'methods' =>
     [
      0 => 'DELETE',
    ],
    'href' => 'routes.polls_delete',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/polls/delete/{id}',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'thread.delete_any',
    'plugin' => 'poll',
  ],
];
