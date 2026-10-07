<?php

declare(strict_types=1);

return  [
  'threads.store' =>
   [
    'name' => 'threads.store',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Web\\ThreadWebController',
      1 => 'store',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.threads_store',
    'prefix_href' => '',
    'slug' => '/threads/create',
    'prefix_slug' => '',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\GuestIdentityMiddleware:thread.create',
    ],
    'permission' => 'thread.create',
    'plugin' => null,
  ],
  'threads.edit' =>
   [
    'name' => 'threads.edit',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Web\\ThreadWebController',
      1 => 'edit',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.threads_edit',
    'prefix_href' => '',
    'slug' => '/threads/{id}/edit',
    'prefix_slug' => '',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\WebAuthMiddleware',
    ],
    'permission' => 'thread.edit',
    'plugin' => null,
  ],
  'threads.update' =>
   [
    'name' => 'threads.update',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Web\\ThreadWebController',
      1 => 'update',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.threads_update',
    'prefix_href' => '',
    'slug' => '/threads/{id}/edit',
    'prefix_slug' => '',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\WebAuthMiddleware',
    ],
    'permission' => 'thread.edit',
    'plugin' => null,
  ],
  'posts.store' =>
   [
    'name' => 'posts.store',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Web\\ThreadWebController',
      1 => 'storeReply',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.posts_store',
    'prefix_href' => '',
    'slug' => '/threads/{threadId}/reply',
    'prefix_slug' => '',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\GuestIdentityMiddleware:post.create',
    ],
    'permission' => 'post.create',
    'plugin' => null,
  ],
  'posts.accept_solution' =>
   [
    'name' => 'posts.accept_solution',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Web\\ThreadWebController',
      1 => 'acceptSolution',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.posts_accept_solution',
    'prefix_href' => '',
    'slug' => '/threads/{threadId}/solution/{postId}',
    'prefix_slug' => '',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\WebAuthMiddleware',
    ],
    'permission' => null,
    'plugin' => null,
  ],
  'categories.show' =>
   [
    'name' => 'categories.show',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Web\\CategoryWebController',
      1 => 'show',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.category_show',
    'prefix_href' => '',
    'slug' => '/categories/{id}',
    'prefix_slug' => '',
    'middlewares' =>
     [
    ],
    'permission' => null,
    'plugin' => null,
    'navigation' =>
     [
      'home' => true,
    ],
  ],
  'bookmarks.index' =>
   [
    'name' => 'bookmarks.index',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Web\\BookmarksController',
      1 => 'index',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.bookmarks',
    'prefix_href' => '',
    'slug' => '/bookmarks',
    'prefix_slug' => '',
    'middlewares' =>
     [
    ],
    'permission' => null,
    'plugin' => null,
  ],
  'subscriptions.index' =>
   [
    'name' => 'subscriptions.index',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Web\\SubscriptionsController',
      1 => 'index',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.subscriptions',
    'prefix_href' => '',
    'slug' => '/subscriptions',
    'prefix_slug' => '',
    'middlewares' =>
     [
    ],
    'permission' => null,
    'plugin' => null,
  ],
];
