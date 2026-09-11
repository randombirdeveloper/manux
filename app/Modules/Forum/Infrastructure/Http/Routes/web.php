<?php

declare(strict_types=1);

return array (
  'forum.index' => 
  array (
    'name' => 'forum.index',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Web\\ForumController',
      1 => 'index',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.home',
    'prefix_href' => '',
    'slug' => '/',
    'prefix_slug' => '',
    'middlewares' => 
    array (
    ),
    'permission' => NULL,
    'plugin' => NULL,
  ),
  'threads.index' => 
  array (
    'name' => 'threads.index',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Web\\ThreadWebController',
      1 => 'index',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.threads',
    'prefix_href' => '',
    'slug' => '/threads',
    'prefix_slug' => '',
    'middlewares' => 
    array (
    ),
    'permission' => NULL,
    'plugin' => NULL,
  ),
  'categories.index' => 
  array (
    'name' => 'categories.index',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Web\\ForumController',
      1 => 'index',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.categories_index',
    'prefix_href' => '',
    'slug' => '/categories',
    'prefix_slug' => '',
    'middlewares' => 
    array (
    ),
    'permission' => NULL,
    'plugin' => NULL,
  ),
  'threads.create' => 
  array (
    'name' => 'threads.create',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Web\\ThreadWebController',
      1 => 'create',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.threads_create',
    'prefix_href' => '',
    'slug' => '/threads/create',
    'prefix_slug' => '',
    'middlewares' => 
    array (
    ),
    'permission' => NULL,
    'plugin' => NULL,
  ),
  'threads.show' => 
  array (
    'name' => 'threads.show',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Web\\ThreadWebController',
      1 => 'show',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.threads_show',
    'prefix_href' => '',
    'slug' => '/threads/{id}',
    'prefix_slug' => '',
    'middlewares' => 
    array (
    ),
    'permission' => NULL,
    'plugin' => NULL,
  ),
  'threads.store' => 
  array (
    'name' => 'threads.store',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Web\\ThreadWebController',
      1 => 'store',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.threads_store',
    'prefix_href' => '',
    'slug' => '/threads/create',
    'prefix_slug' => '',
    'middlewares' => 
    array (
    ),
    'permission' => NULL,
    'plugin' => NULL,
  ),
  'threads.edit' => 
  array (
    'name' => 'threads.edit',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Web\\ThreadWebController',
      1 => 'edit',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.threads_edit',
    'prefix_href' => '',
    'slug' => '/threads/{id}/edit',
    'prefix_slug' => '',
    'middlewares' => 
    array (
    ),
    'permission' => NULL,
    'plugin' => NULL,
  ),
  'threads.update' => 
  array (
    'name' => 'threads.update',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Web\\ThreadWebController',
      1 => 'update',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.threads_update',
    'prefix_href' => '',
    'slug' => '/threads/{id}/edit',
    'prefix_slug' => '',
    'middlewares' => 
    array (
    ),
    'permission' => NULL,
    'plugin' => NULL,
  ),
  'posts.store' => 
  array (
    'name' => 'posts.store',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Web\\ThreadWebController',
      1 => 'storeReply',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.posts_store',
    'prefix_href' => '',
    'slug' => '/threads/{threadId}/reply',
    'prefix_slug' => '',
    'middlewares' => 
    array (
    ),
    'permission' => NULL,
    'plugin' => NULL,
  ),
  'posts.accept_solution' => 
  array (
    'name' => 'posts.accept_solution',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Web\\ThreadWebController',
      1 => 'acceptSolution',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.posts_accept_solution',
    'prefix_href' => '',
    'slug' => '/threads/{threadId}/solution/{postId}',
    'prefix_slug' => '',
    'middlewares' => 
    array (
    ),
    'permission' => NULL,
    'plugin' => NULL,
  ),
  'categories.show' => 
  array (
    'name' => 'categories.show',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Web\\CategoryWebController',
      1 => 'show',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.category_show',
    'prefix_href' => '',
    'slug' => '/categories/{id}',
    'prefix_slug' => '',
    'middlewares' => 
    array (
    ),
    'permission' => NULL,
    'plugin' => NULL,
  ),
  'admin.categories' => 
  array (
    'name' => 'admin.categories',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminCategoryController',
      1 => 'index',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.categories',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/categories',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'category.view',
    'plugin' => NULL,
  ),
  'admin.categories.add' => 
  array (
    'name' => 'admin.categories.add',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminCategoryController',
      1 => 'add',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.categories_add',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/categories/add',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'category.create',
    'plugin' => NULL,
  ),
  'admin.categories.store' => 
  array (
    'name' => 'admin.categories.store',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminCategoryController',
      1 => 'store',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.categories_store',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/categories',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'category.create',
    'plugin' => NULL,
  ),
  'admin.categories.edit' => 
  array (
    'name' => 'admin.categories.edit',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminCategoryController',
      1 => 'edit',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.categories_edit',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/categories/edit/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'category.edit',
    'plugin' => NULL,
  ),
  'admin.categories.update' => 
  array (
    'name' => 'admin.categories.update',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminCategoryController',
      1 => 'update',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.categories_update',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/categories/update/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'category.edit',
    'plugin' => NULL,
  ),
  'admin.categories.delete' => 
  array (
    'name' => 'admin.categories.delete',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminCategoryController',
      1 => 'delete',
    ),
    'methods' => 
    array (
      0 => 'DELETE',
    ),
    'href' => 'routes.categories_delete',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/categories/delete/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'category.delete',
    'plugin' => NULL,
  ),
  'admin.categories.bulk' => 
  array (
    'name' => 'admin.categories.bulk',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminCategoryController',
      1 => 'bulkAction',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.categories_bulk',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/categories/bulk',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'category.edit',
    'plugin' => NULL,
  ),
  'admin.categories.reorder_ajax' => 
  array (
    'name' => 'admin.categories.reorder_ajax',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminCategoryController',
      1 => 'reorderAjax',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.categories_reorder',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/categories/reorder',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'category.edit',
    'plugin' => NULL,
  ),
  'admin.categories.move_up' => 
  array (
    'name' => 'admin.categories.move_up',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminCategoryController',
      1 => 'moveUp',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.categories_move_up',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/categories/move-up/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'category.edit',
    'plugin' => NULL,
  ),
  'admin.categories.move_down' => 
  array (
    'name' => 'admin.categories.move_down',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminCategoryController',
      1 => 'moveDown',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.categories_move_down',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/categories/move-down/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'category.edit',
    'plugin' => NULL,
  ),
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
  'admin.prefixes' => 
  array (
    'name' => 'admin.prefixes',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminPrefixController',
      1 => 'index',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.prefixes',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/prefixes',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'thread.create',
    'plugin' => NULL,
  ),
  'admin.prefixes.add' => 
  array (
    'name' => 'admin.prefixes.add',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminPrefixController',
      1 => 'add',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.prefixes_add',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/prefixes/add',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'thread.create',
    'plugin' => NULL,
  ),
  'admin.prefixes.store' => 
  array (
    'name' => 'admin.prefixes.store',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminPrefixController',
      1 => 'store',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.prefixes_store',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/prefixes',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'thread.create',
    'plugin' => NULL,
  ),
  'admin.prefixes.edit' => 
  array (
    'name' => 'admin.prefixes.edit',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminPrefixController',
      1 => 'edit',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.prefixes_edit',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/prefixes/edit/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'thread.create',
    'plugin' => NULL,
  ),
  'admin.prefixes.update' => 
  array (
    'name' => 'admin.prefixes.update',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminPrefixController',
      1 => 'update',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.prefixes_update',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/prefixes/update/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'thread.create',
    'plugin' => NULL,
  ),
  'admin.prefixes.delete' => 
  array (
    'name' => 'admin.prefixes.delete',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminPrefixController',
      1 => 'destroy',
    ),
    'methods' => 
    array (
      0 => 'DELETE',
    ),
    'href' => 'routes.prefixes_delete',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/prefixes/delete/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'thread.create',
    'plugin' => NULL,
  ),
  'admin.prefixes.bulk' => 
  array (
    'name' => 'admin.prefixes.bulk',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminPrefixController',
      1 => 'bulkAction',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.prefixes_bulk',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/prefixes/bulk',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'thread.create',
    'plugin' => NULL,
  ),
  'admin.tags' => 
  array (
    'name' => 'admin.tags',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminTagController',
      1 => 'index',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.tags',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/tags',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'category.view',
    'plugin' => NULL,
  ),
  'admin.tags.add' => 
  array (
    'name' => 'admin.tags.add',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminTagController',
      1 => 'add',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.tags_add',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/tags/add',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'category.create',
    'plugin' => NULL,
  ),
  'admin.tags.store' => 
  array (
    'name' => 'admin.tags.store',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminTagController',
      1 => 'store',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.tags_store',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/tags',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'category.create',
    'plugin' => NULL,
  ),
  'admin.tags.edit' => 
  array (
    'name' => 'admin.tags.edit',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminTagController',
      1 => 'edit',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.tags_edit',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/tags/edit/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'category.edit',
    'plugin' => NULL,
  ),
  'admin.tags.update' => 
  array (
    'name' => 'admin.tags.update',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminTagController',
      1 => 'update',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.tags_update',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/tags/update/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'category.edit',
    'plugin' => NULL,
  ),
  'admin.tags.delete' => 
  array (
    'name' => 'admin.tags.delete',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminTagController',
      1 => 'delete',
    ),
    'methods' => 
    array (
      0 => 'DELETE',
    ),
    'href' => 'routes.tags_delete',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/tags/delete/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'category.delete',
    'plugin' => NULL,
  ),
  'admin.tags.bulk' => 
  array (
    'name' => 'admin.tags.bulk',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminTagController',
      1 => 'bulkAction',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.tags_bulk',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/tags/bulk',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'category.delete',
    'plugin' => NULL,
  ),
  'bookmarks.index' => 
  array (
    'name' => 'bookmarks.index',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Web\\BookmarksController',
      1 => 'index',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.bookmarks',
    'prefix_href' => '',
    'slug' => '/bookmarks',
    'prefix_slug' => '',
    'middlewares' => 
    array (
    ),
    'permission' => NULL,
    'plugin' => NULL,
  ),
  'subscriptions.index' => 
  array (
    'name' => 'subscriptions.index',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Web\\SubscriptionsController',
      1 => 'index',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.subscriptions',
    'prefix_href' => '',
    'slug' => '/subscriptions',
    'prefix_slug' => '',
    'middlewares' => 
    array (
    ),
    'permission' => NULL,
    'plugin' => NULL,
  ),
);
