<?php

declare(strict_types=1);

return  [
  'admin.moderation' =>
   [
    'name' => 'admin.moderation',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminModerationController',
      1 => 'index',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.moderation',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/moderation',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'moderation.view',
    'plugin' => null,
  ],
  'admin.moderation.edit' =>
   [
    'name' => 'admin.moderation.edit',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminModerationController',
      1 => 'edit',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.moderation_edit',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/moderation/edit/{id}',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'moderation.act',
    'plugin' => null,
  ],
  'admin.moderation.resolve' =>
   [
    'name' => 'admin.moderation.resolve',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminModerationController',
      1 => 'resolve',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.moderation_resolve',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/moderation/resolve/{id}',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'moderation.act',
    'plugin' => null,
  ],
  'admin.moderation.dismiss' =>
   [
    'name' => 'admin.moderation.dismiss',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminModerationController',
      1 => 'dismiss',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.moderation_dismiss',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/moderation/dismiss/{id}',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'moderation.act',
    'plugin' => null,
  ],
];
