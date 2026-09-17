<?php

declare(strict_types=1);

return array (
  'moderation.posts' => 
  array (
    'name' => 'moderation.posts',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Moderation\\ModerationPostController',
      1 => 'index',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => NULL,
    'prefix_href' => NULL,
    'slug' => '/moderation/posts',
    'prefix_slug' => '',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\ModerationAuthMiddleware',
    ),
    'permission' => 'moderation.panel_access',
    'plugin' => NULL,
  ),
  'moderation.posts.edit' => 
  array (
    'name' => 'moderation.posts.edit',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Moderation\\ModerationPostController',
      1 => 'edit',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => NULL,
    'prefix_href' => NULL,
    'slug' => '/moderation/posts/{id}/edit',
    'prefix_slug' => '',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\ModerationAuthMiddleware',
    ),
    'permission' => 'moderation.edit_post',
    'plugin' => NULL,
  ),
  'moderation.posts.update' => 
  array (
    'name' => 'moderation.posts.update',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Moderation\\ModerationPostController',
      1 => 'update',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => NULL,
    'prefix_href' => NULL,
    'slug' => '/moderation/posts/{id}/edit',
    'prefix_slug' => '',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\ModerationAuthMiddleware',
    ),
    'permission' => 'moderation.edit_post',
    'plugin' => NULL,
  ),
  'moderation.posts.delete' => 
  array (
    'name' => 'moderation.posts.delete',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Moderation\\ModerationPostController',
      1 => 'delete',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => NULL,
    'prefix_href' => NULL,
    'slug' => '/moderation/posts/{id}/delete',
    'prefix_slug' => '',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\ModerationAuthMiddleware',
    ),
    'permission' => 'moderation.delete_post',
    'plugin' => NULL,
  ),
  'moderation.posts.restore' => 
  array (
    'name' => 'moderation.posts.restore',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Moderation\\ModerationPostController',
      1 => 'restore',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => NULL,
    'prefix_href' => NULL,
    'slug' => '/moderation/posts/{id}/restore',
    'prefix_slug' => '',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\ModerationAuthMiddleware',
    ),
    'permission' => 'moderation.delete_post',
    'plugin' => NULL,
  ),
  'moderation.posts.batch' => 
  array (
    'name' => 'moderation.posts.batch',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Moderation\\ModerationPostController',
      1 => 'batch',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => NULL,
    'prefix_href' => NULL,
    'slug' => '/moderation/posts/batch',
    'prefix_slug' => '',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\ModerationAuthMiddleware',
    ),
    'permission' => 'moderation.panel_access',
    'plugin' => NULL,
  ),
);
