<?php

declare(strict_types=1);

return  [
  'forum.index' =>
   [
    'name' => 'forum.index',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Web\\ForumController',
      1 => 'index',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.home',
    'prefix_href' => '',
    'slug' => '/',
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
  'threads.index' =>
   [
    'name' => 'threads.index',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Web\\ThreadWebController',
      1 => 'index',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.threads',
    'prefix_href' => '',
    'slug' => '/threads',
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
  'categories.index' =>
   [
    'name' => 'categories.index',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Web\\ForumController',
      1 => 'index',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.categories_index',
    'prefix_href' => '',
    'slug' => '/categories',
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
  'threads.create' =>
   [
    'name' => 'threads.create',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Web\\ThreadWebController',
      1 => 'create',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.threads_create',
    'prefix_href' => '',
    'slug' => '/threads/create',
    'prefix_slug' => '',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\GuestIdentityMiddleware:thread.create',
    ],
    'permission' => 'thread.create',
    'plugin' => null,
    'navigation' =>
     [
      'create' => true,
    ],
  ],
  'threads.show' =>
   [
    'name' => 'threads.show',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Web\\ThreadWebController',
      1 => 'show',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.threads_show',
    'prefix_href' => '',
    'slug' => '/threads/{slug}',
    'prefix_slug' => '',
    'middlewares' =>
     [
    ],
    'permission' => null,
    'plugin' => null,
    'navigation' =>
     [
      'home' => true,
      'thread' => true,
    ],
  ],
  'og.thread' =>
   [
    'name' => 'og.thread',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\DynamicOgImageController',
      1 => 'thread',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.og_thread',
    'prefix_href' => '',
    'slug' => '/og/thread/{id}',
    'prefix_slug' => '',
    'middlewares' =>
     [
    ],
    'permission' => null,
    'plugin' => null,
  ],
];
