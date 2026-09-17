<?php

declare(strict_types=1);

return array (
  'admin.categories' => 
  array (
    'name' => 'admin.categories',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminCategoryController',
      1 => 'index',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.categories',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/categories',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'category.view',
    'plugin' => NULL,
  ),
  'admin.categories.add' => 
  array (
    'name' => 'admin.categories.add',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminCategoryController',
      1 => 'add',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.categories_add',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/categories/add',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'category.create',
    'plugin' => NULL,
  ),
  'admin.categories.store' => 
  array (
    'name' => 'admin.categories.store',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminCategoryController',
      1 => 'store',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.categories_store',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/categories',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'category.create',
    'plugin' => NULL,
  ),
  'admin.categories.edit' => 
  array (
    'name' => 'admin.categories.edit',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminCategoryController',
      1 => 'edit',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.categories_edit',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/categories/edit/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'category.edit',
    'plugin' => NULL,
  ),
  'admin.categories.update' => 
  array (
    'name' => 'admin.categories.update',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminCategoryController',
      1 => 'update',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.categories_update',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/categories/update/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'category.edit',
    'plugin' => NULL,
  ),
  'admin.categories.delete' => 
  array (
    'name' => 'admin.categories.delete',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminCategoryController',
      1 => 'delete',
    ),
    'methods' => 
    array (
      0 => 'DELETE',
    ),
    'href' => 'routes.categories_delete',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/categories/delete/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'category.delete',
    'plugin' => NULL,
  ),
  'admin.categories.bulk' => 
  array (
    'name' => 'admin.categories.bulk',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminCategoryController',
      1 => 'bulkAction',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.categories_bulk',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/categories/bulk',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'category.edit',
    'plugin' => NULL,
  ),
  'admin.categories.reorder_ajax' => 
  array (
    'name' => 'admin.categories.reorder_ajax',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminCategoryController',
      1 => 'reorderAjax',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.categories_reorder',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/categories/reorder',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'category.edit',
    'plugin' => NULL,
  ),
  'admin.categories.move_up' => 
  array (
    'name' => 'admin.categories.move_up',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminCategoryController',
      1 => 'moveUp',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.categories_move_up',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/categories/move-up/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'category.edit',
    'plugin' => NULL,
  ),
  'admin.categories.move_down' => 
  array (
    'name' => 'admin.categories.move_down',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminCategoryController',
      1 => 'moveDown',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.categories_move_down',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/categories/move-down/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'category.edit',
    'plugin' => NULL,
  ),
);
