<?php

declare(strict_types=1);

return  [
  'admin.roles' =>
   [
    'name' => 'admin.roles',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminRoleController',
      1 => 'index',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.roles',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/roles',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'role.view',
    'plugin' => null,
  ],
  'admin.roles.edit' =>
   [
    'name' => 'admin.roles.edit',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminRoleController',
      1 => 'edit',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.roles_edit',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/roles/edit/{id}',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'role.edit',
    'plugin' => null,
  ],
  'admin.roles.store' =>
   [
    'name' => 'admin.roles.store',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminRoleController',
      1 => 'store',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.roles_store',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/roles/permissions',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'role.edit',
    'plugin' => null,
  ],
  'admin.roles.create' =>
   [
    'name' => 'admin.roles.create',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminRoleController',
      1 => 'create',
    ],
    'methods' =>
     [
      0 => 'GET',
      1 => 'POST',
    ],
    'href' => 'routes.roles_create',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/roles/create',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'role.create',
    'plugin' => null,
  ],
  'admin.roles.update' =>
   [
    'name' => 'admin.roles.update',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminRoleController',
      1 => 'update',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.roles_update',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/roles/update',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'role.edit',
    'plugin' => null,
  ],
  'admin.roles.delete' =>
   [
    'name' => 'admin.roles.delete',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminRoleController',
      1 => 'delete',
    ],
    'methods' =>
     [
      0 => 'DELETE',
    ],
    'href' => 'routes.roles_delete',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/roles/delete/{id}',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'role.delete',
    'plugin' => null,
  ],
];
