<?php

declare(strict_types=1);

return  [
  'admin.categories' =>
   [
    'name' => 'admin.categories',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminCategoryController',
      1 => 'index',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.categories',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/categories',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'category.view',
    'plugin' => null,
  ],
  'admin.categories.add' =>
   [
    'name' => 'admin.categories.add',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminCategoryController',
      1 => 'add',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.categories_add',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/categories/add',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'category.create',
    'plugin' => null,
  ],
  'admin.categories.store' =>
   [
    'name' => 'admin.categories.store',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminCategoryController',
      1 => 'store',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.categories_store',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/categories',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'category.create',
    'plugin' => null,
  ],
  'admin.categories.edit' =>
   [
    'name' => 'admin.categories.edit',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminCategoryController',
      1 => 'edit',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.categories_edit',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/categories/edit/{id}',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'category.edit',
    'plugin' => null,
  ],
  'admin.categories.update' =>
   [
    'name' => 'admin.categories.update',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminCategoryController',
      1 => 'update',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.categories_update',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/categories/update/{id}',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'category.edit',
    'plugin' => null,
  ],
  'admin.categories.delete' =>
   [
    'name' => 'admin.categories.delete',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminCategoryController',
      1 => 'delete',
    ],
    'methods' =>
     [
      0 => 'DELETE',
    ],
    'href' => 'routes.categories_delete',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/categories/delete/{id}',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'category.delete',
    'plugin' => null,
  ],
  'admin.categories.bulk' =>
   [
    'name' => 'admin.categories.bulk',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminCategoryController',
      1 => 'bulkAction',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.categories_bulk',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/categories/bulk',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'category.edit',
    'plugin' => null,
  ],
  'admin.categories.reorder_ajax' =>
   [
    'name' => 'admin.categories.reorder_ajax',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminCategoryController',
      1 => 'reorderAjax',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.categories_reorder',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/categories/reorder',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'category.edit',
    'plugin' => null,
  ],
  'admin.categories.move_up' =>
   [
    'name' => 'admin.categories.move_up',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminCategoryController',
      1 => 'moveUp',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.categories_move_up',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/categories/move-up/{id}',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'category.edit',
    'plugin' => null,
  ],
  'admin.categories.move_down' =>
   [
    'name' => 'admin.categories.move_down',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminCategoryController',
      1 => 'moveDown',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.categories_move_down',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/categories/move-down/{id}',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'category.edit',
    'plugin' => null,
  ],
];
