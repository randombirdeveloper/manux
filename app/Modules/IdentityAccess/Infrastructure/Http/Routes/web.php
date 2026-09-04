<?php

declare(strict_types=1);

return array (
  'user.profile' => 
  array (
    'name' => 'user.profile',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Web\\UserWebController',
      1 => 'profile',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.user_profile',
    'prefix_href' => '',
    'slug' => '/u/{username}',
    'prefix_slug' => '',
    'middlewares' => 
    array (
    ),
    'permission' => NULL,
    'plugin' => NULL,
  ),
  'login' => 
  array (
    'name' => 'login',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Web\\AuthWebController',
      1 => 'showLogin',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.login',
    'prefix_href' => '',
    'slug' => '/login',
    'prefix_slug' => '',
    'middlewares' => 
    array (
    ),
    'permission' => NULL,
    'plugin' => NULL,
  ),
  'login.post' => 
  array (
    'name' => 'login.post',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Web\\AuthWebController',
      1 => 'login',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.login_post',
    'prefix_href' => '',
    'slug' => '/login',
    'prefix_slug' => '',
    'middlewares' => 
    array (
    ),
    'permission' => NULL,
    'plugin' => NULL,
  ),
  'register' => 
  array (
    'name' => 'register',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Web\\AuthWebController',
      1 => 'showRegister',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.register',
    'prefix_href' => '',
    'slug' => '/register',
    'prefix_slug' => '',
    'middlewares' => 
    array (
    ),
    'permission' => NULL,
    'plugin' => NULL,
  ),
  'register.post' => 
  array (
    'name' => 'register.post',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Web\\AuthWebController',
      1 => 'register',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.register_post',
    'prefix_href' => '',
    'slug' => '/register',
    'prefix_slug' => '',
    'middlewares' => 
    array (
    ),
    'permission' => NULL,
    'plugin' => NULL,
  ),
  'logout' => 
  array (
    'name' => 'logout',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Web\\AuthWebController',
      1 => 'logout',
    ),
    'methods' => 
    array (
      0 => 'GET',
      1 => 'POST',
    ),
    'href' => 'routes.logout',
    'prefix_href' => '',
    'slug' => '/logout',
    'prefix_slug' => '',
    'middlewares' => 
    array (
    ),
    'permission' => NULL,
    'plugin' => NULL,
  ),
  'user.sessions.index' => 
  array (
    'name' => 'user.sessions.index',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Web\\UserSessionController',
      1 => 'index',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.user_sessions',
    'prefix_href' => '',
    'slug' => '/user/sessions',
    'prefix_slug' => '',
    'middlewares' => 
    array (
    ),
    'permission' => NULL,
    'plugin' => NULL,
  ),
  'user.sessions.destroy' => 
  array (
    'name' => 'user.sessions.destroy',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Web\\UserSessionController',
      1 => 'destroy',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.user_sessions_destroy',
    'prefix_href' => '',
    'slug' => '/user/sessions/destroy/{id}',
    'prefix_slug' => '',
    'middlewares' => 
    array (
    ),
    'permission' => NULL,
    'plugin' => NULL,
  ),
  'user.sessions.destroy_others' => 
  array (
    'name' => 'user.sessions.destroy_others',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Web\\UserSessionController',
      1 => 'destroyOthers',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.user_sessions_destroy_others',
    'prefix_href' => '',
    'slug' => '/user/sessions/destroy-others',
    'prefix_slug' => '',
    'middlewares' => 
    array (
    ),
    'permission' => NULL,
    'plugin' => NULL,
  ),
  'admin.login' => 
  array (
    'name' => 'admin.login',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminAuthController',
      1 => 'showLogin',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.admin_login',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/login',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => NULL,
    'plugin' => NULL,
  ),
  'admin.login.post' => 
  array (
    'name' => 'admin.login.post',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminAuthController',
      1 => 'login',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.admin_login_post',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/login',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => NULL,
    'plugin' => NULL,
  ),
  'admin.logout' => 
  array (
    'name' => 'admin.logout',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminAuthController',
      1 => 'logout',
    ),
    'methods' => 
    array (
      0 => 'GET',
      1 => 'POST',
    ),
    'href' => 'routes.admin_logout',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/logout',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => NULL,
    'plugin' => NULL,
  ),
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
  'admin.roles' => 
  array (
    'name' => 'admin.roles',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminRoleController',
      1 => 'index',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.roles',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/roles',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'role.view',
    'plugin' => NULL,
  ),
  'admin.roles.edit' => 
  array (
    'name' => 'admin.roles.edit',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminRoleController',
      1 => 'edit',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.roles_edit',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/roles/edit/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'role.edit',
    'plugin' => NULL,
  ),
  'admin.roles.store' => 
  array (
    'name' => 'admin.roles.store',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminRoleController',
      1 => 'store',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.roles_store',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/roles/permissions',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'role.edit',
    'plugin' => NULL,
  ),
  'admin.roles.create' => 
  array (
    'name' => 'admin.roles.create',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminRoleController',
      1 => 'create',
    ),
    'methods' => 
    array (
      0 => 'GET',
      1 => 'POST',
    ),
    'href' => 'routes.roles_create',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/roles/create',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'role.create',
    'plugin' => NULL,
  ),
  'admin.roles.update' => 
  array (
    'name' => 'admin.roles.update',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminRoleController',
      1 => 'update',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.roles_update',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/roles/update',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'role.edit',
    'plugin' => NULL,
  ),
  'admin.roles.delete' => 
  array (
    'name' => 'admin.roles.delete',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminRoleController',
      1 => 'delete',
    ),
    'methods' => 
    array (
      0 => 'DELETE',
    ),
    'href' => 'routes.roles_delete',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/roles/delete/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'role.delete',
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
