<?php

declare(strict_types=1);

return  [
  'custom_pages.show' =>
   [
    'name' => 'custom_pages.show',
    'callback' =>
     [
      0 => 'App\\Plugins\\PageBuilderPlugin\\Controllers\\CustomPageWebController',
      1 => 'show',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.custom_pages_show',
    'prefix_href' => '',
    'slug' => '/pages/{slug}',
    'prefix_slug' => '',
    'middlewares' =>
     [
    ],
    'permission' => null,
    'plugin' => 'page_builder',
  ],
  'admin.custom_pages' =>
   [
    'name' => 'admin.custom_pages',
    'callback' =>
     [
      0 => 'App\\Plugins\\PageBuilderPlugin\\Controllers\\AdminCustomPageController',
      1 => 'index',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.custom_pages',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/custom-pages',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.settings',
    'plugin' => 'page_builder',
  ],
  'admin.custom_pages.add' =>
   [
    'name' => 'admin.custom_pages.add',
    'callback' =>
     [
      0 => 'App\\Plugins\\PageBuilderPlugin\\Controllers\\AdminCustomPageController',
      1 => 'add',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.custom_pages_add',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/custom-pages/add',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.settings',
    'plugin' => 'page_builder',
  ],
  'admin.custom_pages.store' =>
   [
    'name' => 'admin.custom_pages.store',
    'callback' =>
     [
      0 => 'App\\Plugins\\PageBuilderPlugin\\Controllers\\AdminCustomPageController',
      1 => 'store',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.custom_pages_store',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/custom-pages',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.settings',
    'plugin' => 'page_builder',
  ],
  'admin.custom_pages.edit' =>
   [
    'name' => 'admin.custom_pages.edit',
    'callback' =>
     [
      0 => 'App\\Plugins\\PageBuilderPlugin\\Controllers\\AdminCustomPageController',
      1 => 'edit',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.custom_pages_edit',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/custom-pages/edit/{id}',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.settings',
    'plugin' => 'page_builder',
  ],
  'admin.custom_pages.update' =>
   [
    'name' => 'admin.custom_pages.update',
    'callback' =>
     [
      0 => 'App\\Plugins\\PageBuilderPlugin\\Controllers\\AdminCustomPageController',
      1 => 'update',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.custom_pages_update',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/custom-pages/update/{id}',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.settings',
    'plugin' => 'page_builder',
  ],
  'admin.custom_pages.delete' =>
   [
    'name' => 'admin.custom_pages.delete',
    'callback' =>
     [
      0 => 'App\\Plugins\\PageBuilderPlugin\\Controllers\\AdminCustomPageController',
      1 => 'destroy',
    ],
    'methods' =>
     [
      0 => 'DELETE',
    ],
    'href' => 'routes.custom_pages_delete',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/custom-pages/delete/{id}',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.settings',
    'plugin' => 'page_builder',
  ],
  'admin.custom_pages.bulk' =>
   [
    'name' => 'admin.custom_pages.bulk',
    'callback' =>
     [
      0 => 'App\\Plugins\\PageBuilderPlugin\\Controllers\\AdminCustomPageController',
      1 => 'bulkAction',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.custom_pages_bulk',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/custom-pages/bulk',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.settings',
    'plugin' => 'page_builder',
  ],
];
