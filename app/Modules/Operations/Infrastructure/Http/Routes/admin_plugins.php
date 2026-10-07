<?php

declare(strict_types=1);

return  [
  'admin.plugins' =>
   [
    'name' => 'admin.plugins',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminPluginController',
      1 => 'index',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.plugins',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/plugins',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'plugin.view',
    'plugin' => null,
  ],
  'admin.plugins.add' =>
   [
    'name' => 'admin.plugins.add',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminPluginController',
      1 => 'add',
    ],
    'methods' =>
     [
      0 => 'GET',
      1 => 'POST',
    ],
    'href' => 'routes.plugins_add',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/plugins/add',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'plugin.manage',
    'plugin' => null,
  ],
  'admin.plugins.store' =>
   [
    'name' => 'admin.plugins.store',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminPluginController',
      1 => 'store',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.plugins_store',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/plugins',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'plugin.manage',
    'plugin' => null,
  ],
  'admin.plugins.edit' =>
   [
    'name' => 'admin.plugins.edit',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminPluginController',
      1 => 'edit',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.plugins_edit',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/plugins/edit/{id}',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'plugin.manage',
    'plugin' => null,
  ],
  'admin.plugins.update' =>
   [
    'name' => 'admin.plugins.update',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminPluginController',
      1 => 'update',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.plugins_update',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/plugins/update/{id}',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'plugin.manage',
    'plugin' => null,
  ],
  'admin.plugins.toggle' =>
   [
    'name' => 'admin.plugins.toggle',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminPluginController',
      1 => 'toggle',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.plugins_toggle',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/plugins/toggle/{id}',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'plugin.manage',
    'plugin' => null,
  ],
  'admin.plugins.uninstall' =>
   [
    'name' => 'admin.plugins.uninstall',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminPluginController',
      1 => 'uninstall',
    ],
    'methods' =>
     [
      0 => 'DELETE',
    ],
    'href' => 'routes.plugins_uninstall',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/plugins/uninstall/{id}',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'plugin.manage',
    'plugin' => null,
  ],
  'admin.plugins.bulk' =>
   [
    'name' => 'admin.plugins.bulk',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminPluginController',
      1 => 'bulkAction',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.plugins_bulk',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/plugins/bulk',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'plugin.manage',
    'plugin' => null,
  ],
];
