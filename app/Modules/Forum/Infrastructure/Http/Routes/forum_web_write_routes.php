<?php

declare(strict_types=1);

return array (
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
      0 => 'App\\Http\\Middlewares\\GuestIdentityMiddleware:thread.create',
    ),
    'permission' => 'thread.create',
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
      0 => 'App\\Http\\Middlewares\\WebAuthMiddleware',
    ),
    'permission' => 'thread.edit',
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
      0 => 'App\\Http\\Middlewares\\WebAuthMiddleware',
    ),
    'permission' => 'thread.edit',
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
      0 => 'App\\Http\\Middlewares\\GuestIdentityMiddleware:post.create',
    ),
    'permission' => 'post.create',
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
      0 => 'App\\Http\\Middlewares\\WebAuthMiddleware',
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
    'navigation' => 
    array (
      'home' => true,
    ),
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
