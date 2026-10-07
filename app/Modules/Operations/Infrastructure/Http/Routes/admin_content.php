<?php

declare(strict_types=1);

return  [
  'admin.badges.add' =>
   [
    'name' => 'admin.badges.add',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminBadgeController',
      1 => 'add',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.badges_add',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/badges/add',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'member.edit',
    'plugin' => null,
  ],
  'admin.badges.store' =>
   [
    'name' => 'admin.badges.store',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminBadgeController',
      1 => 'store',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.badges_store',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/badges',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'member.edit',
    'plugin' => null,
  ],
  'admin.badges.edit' =>
   [
    'name' => 'admin.badges.edit',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminBadgeController',
      1 => 'edit',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.badges_edit',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/badges/edit/{id}',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'member.edit',
    'plugin' => null,
  ],
  'admin.badges.update' =>
   [
    'name' => 'admin.badges.update',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminBadgeController',
      1 => 'update',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.badges_update',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/badges/update/{id}',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'member.edit',
    'plugin' => null,
  ],
  'admin.badges.delete' =>
   [
    'name' => 'admin.badges.delete',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminBadgeController',
      1 => 'delete',
    ],
    'methods' =>
     [
      0 => 'DELETE',
    ],
    'href' => 'routes.badges_delete',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/badges/delete/{id}',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'member.edit',
    'plugin' => null,
  ],
  'admin.badges.bulk' =>
   [
    'name' => 'admin.badges.bulk',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminBadgeController',
      1 => 'bulkAction',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.badges_bulk',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/badges/bulk',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'member.edit',
    'plugin' => null,
  ],
  'admin.post_revisions' =>
   [
    'name' => 'admin.post_revisions',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminPostRevisionController',
      1 => 'index',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.post_revisions',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/post-revisions',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'moderation.view',
    'plugin' => null,
  ],
  'admin.post_revisions.view' =>
   [
    'name' => 'admin.post_revisions.view',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminPostRevisionController',
      1 => 'view',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.post_revisions_view',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/post-revisions/view/{id}',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'moderation.view',
    'plugin' => null,
  ],
  'admin.post_revisions.revert' =>
   [
    'name' => 'admin.post_revisions.revert',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminPostRevisionController',
      1 => 'revert',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.post_revisions_revert',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/post-revisions/revert/{id}',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'moderation.act',
    'plugin' => null,
  ],
];
