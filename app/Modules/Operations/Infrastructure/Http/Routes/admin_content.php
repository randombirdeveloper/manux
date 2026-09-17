<?php

declare(strict_types=1);

return array (
  'admin.badges.add' => 
  array (
    'name' => 'admin.badges.add',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminBadgeController',
      1 => 'add',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.badges_add',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/badges/add',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'member.edit',
    'plugin' => NULL,
  ),
  'admin.badges.store' => 
  array (
    'name' => 'admin.badges.store',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminBadgeController',
      1 => 'store',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.badges_store',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/badges',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'member.edit',
    'plugin' => NULL,
  ),
  'admin.badges.edit' => 
  array (
    'name' => 'admin.badges.edit',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminBadgeController',
      1 => 'edit',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.badges_edit',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/badges/edit/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'member.edit',
    'plugin' => NULL,
  ),
  'admin.badges.update' => 
  array (
    'name' => 'admin.badges.update',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminBadgeController',
      1 => 'update',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.badges_update',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/badges/update/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'member.edit',
    'plugin' => NULL,
  ),
  'admin.badges.delete' => 
  array (
    'name' => 'admin.badges.delete',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminBadgeController',
      1 => 'delete',
    ),
    'methods' => 
    array (
      0 => 'DELETE',
    ),
    'href' => 'routes.badges_delete',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/badges/delete/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'member.edit',
    'plugin' => NULL,
  ),
  'admin.badges.bulk' => 
  array (
    'name' => 'admin.badges.bulk',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminBadgeController',
      1 => 'bulkAction',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.badges_bulk',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/badges/bulk',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'member.edit',
    'plugin' => NULL,
  ),
  'admin.post_revisions' => 
  array (
    'name' => 'admin.post_revisions',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminPostRevisionController',
      1 => 'index',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.post_revisions',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/post-revisions',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'moderation.view',
    'plugin' => NULL,
  ),
  'admin.post_revisions.view' => 
  array (
    'name' => 'admin.post_revisions.view',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminPostRevisionController',
      1 => 'view',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.post_revisions_view',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/post-revisions/view/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'moderation.view',
    'plugin' => NULL,
  ),
  'admin.post_revisions.revert' => 
  array (
    'name' => 'admin.post_revisions.revert',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminPostRevisionController',
      1 => 'revert',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.post_revisions_revert',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/post-revisions/revert/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'moderation.act',
    'plugin' => NULL,
  ),
);
