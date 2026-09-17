<?php

declare(strict_types=1);

return array (
  'admin.topics' => 
  array (
    'name' => 'admin.topics',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminTopicController',
      1 => 'index',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.topics',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/topics',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'thread.view',
    'plugin' => NULL,
  ),
  'admin.topics.add' => 
  array (
    'name' => 'admin.topics.add',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminTopicController',
      1 => 'add',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.topics_add',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/topics/add',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'thread.create',
    'plugin' => NULL,
  ),
  'admin.topics.store' => 
  array (
    'name' => 'admin.topics.store',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminTopicController',
      1 => 'store',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.topics_store',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/topics',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'thread.create',
    'plugin' => NULL,
  ),
  'admin.topics.edit' => 
  array (
    'name' => 'admin.topics.edit',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminTopicController',
      1 => 'edit',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.topics_edit',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/topics/edit/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'thread.edit_any',
    'plugin' => NULL,
  ),
  'admin.topics.update' => 
  array (
    'name' => 'admin.topics.update',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminTopicController',
      1 => 'update',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.topics_update',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/topics/update/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'thread.edit_any',
    'plugin' => NULL,
  ),
  'admin.topics.lock' => 
  array (
    'name' => 'admin.topics.lock',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminTopicController',
      1 => 'lock',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.topics_lock',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/topics/lock/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'thread.lock',
    'plugin' => NULL,
  ),
  'admin.topics.unlock' => 
  array (
    'name' => 'admin.topics.unlock',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminTopicController',
      1 => 'unlock',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.topics_unlock',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/topics/unlock/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'thread.lock',
    'plugin' => NULL,
  ),
  'admin.topics.delete' => 
  array (
    'name' => 'admin.topics.delete',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminTopicController',
      1 => 'delete',
    ),
    'methods' => 
    array (
      0 => 'DELETE',
    ),
    'href' => 'routes.topics_delete',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/topics/delete/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'thread.delete_any',
    'plugin' => NULL,
  ),
  'admin.topics.bulk' => 
  array (
    'name' => 'admin.topics.bulk',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminTopicController',
      1 => 'bulkAction',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.topics_bulk',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/topics/bulk',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'thread.edit_any',
    'plugin' => NULL,
  ),
);
