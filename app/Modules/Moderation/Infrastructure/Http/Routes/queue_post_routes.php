<?php

declare(strict_types=1);

return  [
  'moderation.posts' =>
   [
    'name' => 'moderation.posts',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Moderation\\ModerationPostController',
      1 => 'index',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => null,
    'prefix_href' => null,
    'slug' => '/moderation/posts',
    'prefix_slug' => '',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\ModerationAuthMiddleware',
    ],
    'permission' => 'moderation.panel_access',
    'plugin' => null,
  ],
  'moderation.posts.edit' =>
   [
    'name' => 'moderation.posts.edit',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Moderation\\ModerationPostController',
      1 => 'edit',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => null,
    'prefix_href' => null,
    'slug' => '/moderation/posts/{id}/edit',
    'prefix_slug' => '',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\ModerationAuthMiddleware',
    ],
    'permission' => 'moderation.edit_post',
    'plugin' => null,
  ],
  'moderation.posts.update' =>
   [
    'name' => 'moderation.posts.update',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Moderation\\ModerationPostController',
      1 => 'update',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => null,
    'prefix_href' => null,
    'slug' => '/moderation/posts/{id}/edit',
    'prefix_slug' => '',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\ModerationAuthMiddleware',
    ],
    'permission' => 'moderation.edit_post',
    'plugin' => null,
  ],
  'moderation.posts.delete' =>
   [
    'name' => 'moderation.posts.delete',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Moderation\\ModerationPostController',
      1 => 'delete',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => null,
    'prefix_href' => null,
    'slug' => '/moderation/posts/{id}/delete',
    'prefix_slug' => '',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\ModerationAuthMiddleware',
    ],
    'permission' => 'moderation.delete_post',
    'plugin' => null,
  ],
  'moderation.posts.restore' =>
   [
    'name' => 'moderation.posts.restore',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Moderation\\ModerationPostController',
      1 => 'restore',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => null,
    'prefix_href' => null,
    'slug' => '/moderation/posts/{id}/restore',
    'prefix_slug' => '',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\ModerationAuthMiddleware',
    ],
    'permission' => 'moderation.delete_post',
    'plugin' => null,
  ],
  'moderation.posts.batch' =>
   [
    'name' => 'moderation.posts.batch',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Moderation\\ModerationPostController',
      1 => 'batch',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => null,
    'prefix_href' => null,
    'slug' => '/moderation/posts/batch',
    'prefix_slug' => '',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\ModerationAuthMiddleware',
    ],
    'permission' => 'moderation.panel_access',
    'plugin' => null,
  ],
];
