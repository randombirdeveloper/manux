<?php

declare(strict_types=1);

return array (
  'admin.polls' => 
  array (
    'name' => 'admin.polls',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminPollController',
      1 => 'index',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.polls',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/polls',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => 'poll',
  ),
  'admin.polls.add' => 
  array (
    'name' => 'admin.polls.add',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminPollController',
      1 => 'add',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.polls_add',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/polls/add',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'thread.create',
    'plugin' => 'poll',
  ),
  'admin.polls.store' => 
  array (
    'name' => 'admin.polls.store',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminPollController',
      1 => 'store',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.polls_store',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/polls',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'thread.create',
    'plugin' => 'poll',
  ),
  'admin.polls.edit' => 
  array (
    'name' => 'admin.polls.edit',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminPollController',
      1 => 'edit',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.polls_edit',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/polls/edit/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'thread.edit_any',
    'plugin' => 'poll',
  ),
  'admin.polls.update' => 
  array (
    'name' => 'admin.polls.update',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminPollController',
      1 => 'update',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.polls_update',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/polls/update/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'thread.edit_any',
    'plugin' => 'poll',
  ),
  'admin.polls.delete' => 
  array (
    'name' => 'admin.polls.delete',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminPollController',
      1 => 'destroy',
    ),
    'methods' => 
    array (
      0 => 'DELETE',
    ),
    'href' => 'routes.polls_delete',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/polls/delete/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'thread.delete_any',
    'plugin' => 'poll',
  ),
);
