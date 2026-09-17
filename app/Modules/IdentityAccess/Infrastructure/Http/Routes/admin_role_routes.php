<?php

declare(strict_types=1);

return array (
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
);
