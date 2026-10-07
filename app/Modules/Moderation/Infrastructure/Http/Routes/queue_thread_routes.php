<?php

declare(strict_types=1);

return  [
  'moderation.dashboard' =>
   [
    'name' => 'moderation.dashboard',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Moderation\\ModerationDashboardController',
      1 => 'index',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => null,
    'prefix_href' => null,
    'slug' => '/moderation',
    'prefix_slug' => '',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\ModerationAuthMiddleware',
    ],
    'permission' => 'moderation.panel_access',
    'plugin' => null,
  ],
  'moderation.threads' =>
   [
    'name' => 'moderation.threads',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Moderation\\ModerationThreadController',
      1 => 'index',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => null,
    'prefix_href' => null,
    'slug' => '/moderation/threads',
    'prefix_slug' => '',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\ModerationAuthMiddleware',
    ],
    'permission' => 'moderation.panel_access',
    'plugin' => null,
  ],
  'moderation.threads.edit' =>
   [
    'name' => 'moderation.threads.edit',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Moderation\\ModerationThreadController',
      1 => 'edit',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => null,
    'prefix_href' => null,
    'slug' => '/moderation/threads/{id}/edit',
    'prefix_slug' => '',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\ModerationAuthMiddleware',
    ],
    'permission' => 'moderation.edit_thread',
    'plugin' => null,
  ],
  'moderation.threads.update' =>
   [
    'name' => 'moderation.threads.update',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Moderation\\ModerationThreadController',
      1 => 'update',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => null,
    'prefix_href' => null,
    'slug' => '/moderation/threads/{id}/edit',
    'prefix_slug' => '',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\ModerationAuthMiddleware',
    ],
    'permission' => 'moderation.edit_thread',
    'plugin' => null,
  ],
  'moderation.threads.move' =>
   [
    'name' => 'moderation.threads.move',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Moderation\\ModerationThreadController',
      1 => 'move',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => null,
    'prefix_href' => null,
    'slug' => '/moderation/threads/{id}/move',
    'prefix_slug' => '',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\ModerationAuthMiddleware',
    ],
    'permission' => 'moderation.move_thread',
    'plugin' => null,
  ],
  'moderation.threads.delete' =>
   [
    'name' => 'moderation.threads.delete',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Moderation\\ModerationThreadController',
      1 => 'delete',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => null,
    'prefix_href' => null,
    'slug' => '/moderation/threads/{id}/delete',
    'prefix_slug' => '',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\ModerationAuthMiddleware',
    ],
    'permission' => 'moderation.delete_thread',
    'plugin' => null,
  ],
  'moderation.threads.restore' =>
   [
    'name' => 'moderation.threads.restore',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Moderation\\ModerationThreadController',
      1 => 'restore',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => null,
    'prefix_href' => null,
    'slug' => '/moderation/threads/{id}/restore',
    'prefix_slug' => '',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\ModerationAuthMiddleware',
    ],
    'permission' => 'moderation.delete_thread',
    'plugin' => null,
  ],
  'moderation.threads.batch' =>
   [
    'name' => 'moderation.threads.batch',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Moderation\\ModerationThreadController',
      1 => 'batch',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => null,
    'prefix_href' => null,
    'slug' => '/moderation/threads/batch',
    'prefix_slug' => '',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\ModerationAuthMiddleware',
    ],
    'permission' => 'moderation.panel_access',
    'plugin' => null,
  ],
];
