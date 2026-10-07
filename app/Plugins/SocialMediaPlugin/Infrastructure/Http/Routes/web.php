<?php

declare(strict_types=1);

return  [
  'admin.social' =>
   [
    'name' => 'admin.social',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminSocialController',
      1 => 'index',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.social',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/social',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.settings',
    'plugin' => 'social_media',
  ],
  'admin.social.add' =>
   [
    'name' => 'admin.social.add',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminSocialController',
      1 => 'add',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.social_add',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/social/add',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'settings.edit',
    'plugin' => 'social_media',
  ],
  'admin.social.store' =>
   [
    'name' => 'admin.social.store',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminSocialController',
      1 => 'store',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.social_store',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/social',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'settings.edit',
    'plugin' => 'social_media',
  ],
  'admin.social.edit' =>
   [
    'name' => 'admin.social.edit',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminSocialController',
      1 => 'edit',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.social_edit',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/social/edit/{id}',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'settings.edit',
    'plugin' => 'social_media',
  ],
  'admin.social.update' =>
   [
    'name' => 'admin.social.update',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminSocialController',
      1 => 'update',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.social_update',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/social/update/{id}',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'settings.edit',
    'plugin' => 'social_media',
  ],
  'admin.social.delete' =>
   [
    'name' => 'admin.social.delete',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminSocialController',
      1 => 'destroy',
    ],
    'methods' =>
     [
      0 => 'DELETE',
    ],
    'href' => 'routes.social_delete',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/social/delete/{id}',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'settings.edit',
    'plugin' => 'social_media',
  ],
  'admin.social.reorder' =>
   [
    'name' => 'admin.social.reorder',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminSocialController',
      1 => 'reorder',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.social_reorder',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/social/reorder',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'settings.edit',
    'plugin' => 'social_media',
  ],
  'admin.social.reorder_ajax' =>
   [
    'name' => 'admin.social.reorder_ajax',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminSocialController',
      1 => 'reorderAjax',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.social_reorder_ajax',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/social/reorder-ajax',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'settings.edit',
    'plugin' => 'social_media',
  ],
  'admin.social.bulk' =>
   [
    'name' => 'admin.social.bulk',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminSocialController',
      1 => 'bulkAction',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.social_bulk',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/social/bulk',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'settings.edit',
    'plugin' => 'social_media',
  ],
];
