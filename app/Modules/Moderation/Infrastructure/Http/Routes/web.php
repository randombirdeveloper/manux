<?php

declare(strict_types=1);

return array (
  'admin.moderation' => 
  array (
    'name' => 'admin.moderation',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminModerationController',
      1 => 'index',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.moderation',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/moderation',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'moderation.view',
    'plugin' => NULL,
  ),
  'admin.moderation.edit' => 
  array (
    'name' => 'admin.moderation.edit',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminModerationController',
      1 => 'edit',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.moderation_edit',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/moderation/edit/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'moderation.act',
    'plugin' => NULL,
  ),
  'admin.moderation.resolve' => 
  array (
    'name' => 'admin.moderation.resolve',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminModerationController',
      1 => 'resolve',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.moderation_resolve',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/moderation/resolve/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'moderation.act',
    'plugin' => NULL,
  ),
  'admin.moderation.dismiss' => 
  array (
    'name' => 'admin.moderation.dismiss',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminModerationController',
      1 => 'dismiss',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.moderation_dismiss',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/moderation/dismiss/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'moderation.act',
    'plugin' => NULL,
  ),
);
