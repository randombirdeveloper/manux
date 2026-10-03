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
    'navigation' =>
    array (
      'home' => true,
    ),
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
    'navigation' =>
    array (
      'home' => true,
    ),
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
    'navigation' =>
    array (
      'home' => true,
    ),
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
      0 => 'App\\Http\\Middlewares\\GuestIdentityMiddleware:thread.create',
    ),
    'permission' => 'thread.create',
    'plugin' => NULL,
    'navigation' =>
    array (
      'create' => true,
    ),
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
    'slug' => '/threads/{slug}',
    'prefix_slug' => '',
    'middlewares' =>
    array (
    ),
    'permission' => NULL,
    'plugin' => NULL,
    'navigation' =>
    array (
      'home' => true,
      'thread' => true,
    ),
  ),
  'og.thread' =>
  array (
    'name' => 'og.thread',
    'callback' =>
    array (
      0 => 'App\\Http\\Controllers\\DynamicOgImageController',
      1 => 'thread',
    ),
    'methods' =>
    array (
      0 => 'GET',
    ),
    'href' => 'routes.og_thread',
    'prefix_href' => '',
    'slug' => '/og/thread/{id}',
    'prefix_slug' => '',
    'middlewares' =>
    array (
    ),
    'permission' => NULL,
    'plugin' => NULL,
  ),
);
