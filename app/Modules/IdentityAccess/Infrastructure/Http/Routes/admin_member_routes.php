<?php

declare(strict_types=1);

return array (
  'admin.members' => 
  array (
    'name' => 'admin.members',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminMemberController',
      1 => 'index',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.members',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/members',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'member.view',
    'plugin' => NULL,
  ),
  'admin.members.add' => 
  array (
    'name' => 'admin.members.add',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminMemberController',
      1 => 'add',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.members_add',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/members/add',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'member.create',
    'plugin' => NULL,
  ),
  'admin.members.store' => 
  array (
    'name' => 'admin.members.store',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminMemberController',
      1 => 'store',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.members_store',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/members',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'member.create',
    'plugin' => NULL,
  ),
  'admin.members.edit' => 
  array (
    'name' => 'admin.members.edit',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminMemberController',
      1 => 'edit',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.members_edit',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/members/edit/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'member.edit',
    'plugin' => NULL,
  ),
  'admin.members.update' => 
  array (
    'name' => 'admin.members.update',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminMemberController',
      1 => 'update',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.members_update',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/members/update/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'member.edit',
    'plugin' => NULL,
  ),
  'admin.members.ban' => 
  array (
    'name' => 'admin.members.ban',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminMemberController',
      1 => 'ban',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.members_ban',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/members/ban/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'member.edit',
    'plugin' => NULL,
  ),
  'admin.members.unban' => 
  array (
    'name' => 'admin.members.unban',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminMemberController',
      1 => 'unban',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.members_unban',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/members/unban/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'member.edit',
    'plugin' => NULL,
  ),
  'admin.members.delete' => 
  array (
    'name' => 'admin.members.delete',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminMemberController',
      1 => 'delete',
    ),
    'methods' => 
    array (
      0 => 'DELETE',
    ),
    'href' => 'routes.members_delete',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/members/delete/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'member.delete',
    'plugin' => NULL,
  ),
  'admin.members.bulk' => 
  array (
    'name' => 'admin.members.bulk',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminMemberController',
      1 => 'bulkAction',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.members_bulk',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/members/bulk',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'member.edit',
    'plugin' => NULL,
  ),
  'admin.tokens' => 
  array (
    'name' => 'admin.tokens',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminTokenController',
      1 => 'index',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.tokens',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/tokens',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => NULL,
  ),
  'admin.tokens.revoke' => 
  array (
    'name' => 'admin.tokens.revoke',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminTokenController',
      1 => 'revoke',
    ),
    'methods' => 
    array (
      0 => 'DELETE',
    ),
    'href' => 'routes.tokens_revoke',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/tokens/revoke/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => NULL,
  ),
);
