<?php

declare(strict_types=1);

return array (
  'custom_pages.show' => 
  array (
    'name' => 'custom_pages.show',
    'callback' => 
    array (
      0 => 'App\\Plugins\\PageBuilderPlugin\\Controllers\\CustomPageWebController',
      1 => 'show',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.custom_pages_show',
    'prefix_href' => '',
    'slug' => '/pages/{slug}',
    'prefix_slug' => '',
    'middlewares' => 
    array (
    ),
    'permission' => NULL,
    'plugin' => 'page_builder',
  ),
  'admin.custom_pages' => 
  array (
    'name' => 'admin.custom_pages',
    'callback' => 
    array (
      0 => 'App\\Plugins\\PageBuilderPlugin\\Controllers\\AdminCustomPageController',
      1 => 'index',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.custom_pages',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/custom-pages',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => 'page_builder',
  ),
  'admin.custom_pages.add' => 
  array (
    'name' => 'admin.custom_pages.add',
    'callback' => 
    array (
      0 => 'App\\Plugins\\PageBuilderPlugin\\Controllers\\AdminCustomPageController',
      1 => 'add',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.custom_pages_add',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/custom-pages/add',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => 'page_builder',
  ),
  'admin.custom_pages.store' => 
  array (
    'name' => 'admin.custom_pages.store',
    'callback' => 
    array (
      0 => 'App\\Plugins\\PageBuilderPlugin\\Controllers\\AdminCustomPageController',
      1 => 'store',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.custom_pages_store',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/custom-pages',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => 'page_builder',
  ),
  'admin.custom_pages.edit' => 
  array (
    'name' => 'admin.custom_pages.edit',
    'callback' => 
    array (
      0 => 'App\\Plugins\\PageBuilderPlugin\\Controllers\\AdminCustomPageController',
      1 => 'edit',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.custom_pages_edit',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/custom-pages/edit/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => 'page_builder',
  ),
  'admin.custom_pages.update' => 
  array (
    'name' => 'admin.custom_pages.update',
    'callback' => 
    array (
      0 => 'App\\Plugins\\PageBuilderPlugin\\Controllers\\AdminCustomPageController',
      1 => 'update',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.custom_pages_update',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/custom-pages/update/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => 'page_builder',
  ),
  'admin.custom_pages.delete' => 
  array (
    'name' => 'admin.custom_pages.delete',
    'callback' => 
    array (
      0 => 'App\\Plugins\\PageBuilderPlugin\\Controllers\\AdminCustomPageController',
      1 => 'destroy',
    ),
    'methods' => 
    array (
      0 => 'DELETE',
    ),
    'href' => 'routes.custom_pages_delete',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/custom-pages/delete/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => 'page_builder',
  ),
  'admin.custom_pages.bulk' => 
  array (
    'name' => 'admin.custom_pages.bulk',
    'callback' => 
    array (
      0 => 'App\\Plugins\\PageBuilderPlugin\\Controllers\\AdminCustomPageController',
      1 => 'bulkAction',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.custom_pages_bulk',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/custom-pages/bulk',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => 'page_builder',
  ),
);
