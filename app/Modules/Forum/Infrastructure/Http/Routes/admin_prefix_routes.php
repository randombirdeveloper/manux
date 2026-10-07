<?php

declare(strict_types=1);

return  [
  'admin.prefixes' =>
   [
    'name' => 'admin.prefixes',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminPrefixController',
      1 => 'index',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.prefixes',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/prefixes',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'thread.create',
    'plugin' => null,
  ],
  'admin.prefixes.add' =>
   [
    'name' => 'admin.prefixes.add',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminPrefixController',
      1 => 'add',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.prefixes_add',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/prefixes/add',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'thread.create',
    'plugin' => null,
  ],
  'admin.prefixes.store' =>
   [
    'name' => 'admin.prefixes.store',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminPrefixController',
      1 => 'store',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.prefixes_store',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/prefixes',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'thread.create',
    'plugin' => null,
  ],
  'admin.prefixes.edit' =>
   [
    'name' => 'admin.prefixes.edit',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminPrefixController',
      1 => 'edit',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.prefixes_edit',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/prefixes/edit/{id}',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'thread.create',
    'plugin' => null,
  ],
  'admin.prefixes.update' =>
   [
    'name' => 'admin.prefixes.update',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminPrefixController',
      1 => 'update',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.prefixes_update',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/prefixes/update/{id}',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'thread.create',
    'plugin' => null,
  ],
  'admin.prefixes.delete' =>
   [
    'name' => 'admin.prefixes.delete',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminPrefixController',
      1 => 'destroy',
    ],
    'methods' =>
     [
      0 => 'DELETE',
    ],
    'href' => 'routes.prefixes_delete',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/prefixes/delete/{id}',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'thread.create',
    'plugin' => null,
  ],
  'admin.prefixes.bulk' =>
   [
    'name' => 'admin.prefixes.bulk',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminPrefixController',
      1 => 'bulkAction',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.prefixes_bulk',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/prefixes/bulk',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'thread.create',
    'plugin' => null,
  ],
];
