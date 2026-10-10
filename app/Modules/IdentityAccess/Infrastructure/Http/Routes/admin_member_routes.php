<?php

declare(strict_types=1);

return  [
  'admin.members' =>
   [
    'name' => 'admin.members',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminMemberController',
      1 => 'index',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.members',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/members',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'member.view',
    'plugin' => null,
  ],
  'admin.members.add' =>
   [
    'name' => 'admin.members.add',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminMemberController',
      1 => 'add',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.members_add',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/members/add',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'member.create',
    'plugin' => null,
  ],
  'admin.members.store' =>
   [
    'name' => 'admin.members.store',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminMemberController',
      1 => 'store',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.members_store',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/members',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'member.create',
    'plugin' => null,
  ],
  'admin.members.edit' =>
   [
    'name' => 'admin.members.edit',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminMemberController',
      1 => 'edit',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.members_edit',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/members/edit/{id}',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'member.edit',
    'plugin' => null,
  ],
  'admin.members.update' =>
   [
    'name' => 'admin.members.update',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminMemberController',
      1 => 'update',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.members_update',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/members/update/{id}',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'member.edit',
    'plugin' => null,
  ],
  'admin.members.ban' =>
   [
    'name' => 'admin.members.ban',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminMemberController',
      1 => 'ban',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.members_ban',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/members/ban/{id}',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'member.edit',
    'plugin' => null,
  ],
  'admin.members.unban' =>
   [
    'name' => 'admin.members.unban',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminMemberController',
      1 => 'unban',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.members_unban',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/members/unban/{id}',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'member.edit',
    'plugin' => null,
  ],
  'admin.members.delete' =>
   [
    'name' => 'admin.members.delete',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminMemberController',
      1 => 'delete',
    ],
    'methods' =>
     [
      0 => 'DELETE',
    ],
    'href' => 'routes.members_delete',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/members/delete/{id}',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'member.delete',
    'plugin' => null,
  ],
  'admin.members.bulk' =>
   [
    'name' => 'admin.members.bulk',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminMemberController',
      1 => 'bulkAction',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.members_bulk',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/members/bulk',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'member.edit',
    'plugin' => null,
  ],
  'admin.tokens' =>
   [
    'name' => 'admin.tokens',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminTokenController',
      1 => 'index',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.tokens',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/tokens',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.settings',
    'plugin' => null,
  ],
  'admin.tokens.revoke' =>
   [
    'name' => 'admin.tokens.revoke',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminTokenController',
      1 => 'revoke',
    ],
    'methods' =>
     [
      0 => 'DELETE',
    ],
    'href' => 'routes.tokens_revoke',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/tokens/revoke/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => ['App\\Http\\Middlewares\\AdminAuthMiddleware'],
    'permission' => 'system.settings',
    'plugin' => null,
  ],
  'admin.members.impersonate' => [
    'name' => 'admin.members.impersonate',
    'callback' => ['App\\Http\\Controllers\\Admin\\AdminImpersonationController', 'impersonate'],
    'methods' => ['POST'],
    'href' => 'routes.members_impersonate',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/members/impersonate/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => ['App\\Http\\Middlewares\\AdminAuthMiddleware'],
    'permission' => 'member.edit',
    'plugin' => null,
  ],
  'impersonation.leave' => [
    'name' => 'impersonation.leave',
    'callback' => ['App\\Http\\Controllers\\Admin\\AdminImpersonationController', 'leave'],
    'methods' => ['POST'],
    'href' => 'routes.impersonation_leave',
    'prefix_href' => null,
    'slug' => '/impersonation/leave',
    'prefix_slug' => null,
    'middlewares' => [],
    'permission' => null,
    'plugin' => null,
  ],
];
