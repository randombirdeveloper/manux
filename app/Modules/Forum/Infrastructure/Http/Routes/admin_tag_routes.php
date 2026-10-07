<?php

declare(strict_types=1);

return  [
  'admin.tags' =>
   [
    'name' => 'admin.tags',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminTagController',
      1 => 'index',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.tags',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/tags',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'category.view',
    'plugin' => null,
  ],
  'admin.tags.add' =>
   [
    'name' => 'admin.tags.add',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminTagController',
      1 => 'add',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.tags_add',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/tags/add',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'category.create',
    'plugin' => null,
  ],
  'admin.tags.store' =>
   [
    'name' => 'admin.tags.store',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminTagController',
      1 => 'store',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.tags_store',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/tags',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'category.create',
    'plugin' => null,
  ],
  'admin.tags.edit' =>
   [
    'name' => 'admin.tags.edit',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminTagController',
      1 => 'edit',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.tags_edit',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/tags/edit/{id}',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'category.edit',
    'plugin' => null,
  ],
  'admin.tags.update' =>
   [
    'name' => 'admin.tags.update',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminTagController',
      1 => 'update',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.tags_update',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/tags/update/{id}',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'category.edit',
    'plugin' => null,
  ],
  'admin.tags.delete' =>
   [
    'name' => 'admin.tags.delete',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminTagController',
      1 => 'delete',
    ],
    'methods' =>
     [
      0 => 'DELETE',
    ],
    'href' => 'routes.tags_delete',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/tags/delete/{id}',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'category.delete',
    'plugin' => null,
  ],
  'admin.tags.bulk' =>
   [
    'name' => 'admin.tags.bulk',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminTagController',
      1 => 'bulkAction',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.tags_bulk',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/tags/bulk',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'category.delete',
    'plugin' => null,
  ],
];
