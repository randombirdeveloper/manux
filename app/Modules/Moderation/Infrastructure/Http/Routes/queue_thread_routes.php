<?php

declare(strict_types=1);

return array (
  'moderation.dashboard' => 
  array (
    'name' => 'moderation.dashboard',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Moderation\\ModerationDashboardController',
      1 => 'index',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => NULL,
    'prefix_href' => NULL,
    'slug' => '/moderation',
    'prefix_slug' => '',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\ModerationAuthMiddleware',
    ),
    'permission' => 'moderation.panel_access',
    'plugin' => NULL,
  ),
  'moderation.threads' => 
  array (
    'name' => 'moderation.threads',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Moderation\\ModerationThreadController',
      1 => 'index',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => NULL,
    'prefix_href' => NULL,
    'slug' => '/moderation/threads',
    'prefix_slug' => '',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\ModerationAuthMiddleware',
    ),
    'permission' => 'moderation.panel_access',
    'plugin' => NULL,
  ),
  'moderation.threads.edit' => 
  array (
    'name' => 'moderation.threads.edit',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Moderation\\ModerationThreadController',
      1 => 'edit',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => NULL,
    'prefix_href' => NULL,
    'slug' => '/moderation/threads/{id}/edit',
    'prefix_slug' => '',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\ModerationAuthMiddleware',
    ),
    'permission' => 'moderation.edit_thread',
    'plugin' => NULL,
  ),
  'moderation.threads.update' => 
  array (
    'name' => 'moderation.threads.update',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Moderation\\ModerationThreadController',
      1 => 'update',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => NULL,
    'prefix_href' => NULL,
    'slug' => '/moderation/threads/{id}/edit',
    'prefix_slug' => '',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\ModerationAuthMiddleware',
    ),
    'permission' => 'moderation.edit_thread',
    'plugin' => NULL,
  ),
  'moderation.threads.move' => 
  array (
    'name' => 'moderation.threads.move',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Moderation\\ModerationThreadController',
      1 => 'move',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => NULL,
    'prefix_href' => NULL,
    'slug' => '/moderation/threads/{id}/move',
    'prefix_slug' => '',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\ModerationAuthMiddleware',
    ),
    'permission' => 'moderation.move_thread',
    'plugin' => NULL,
  ),
  'moderation.threads.delete' => 
  array (
    'name' => 'moderation.threads.delete',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Moderation\\ModerationThreadController',
      1 => 'delete',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => NULL,
    'prefix_href' => NULL,
    'slug' => '/moderation/threads/{id}/delete',
    'prefix_slug' => '',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\ModerationAuthMiddleware',
    ),
    'permission' => 'moderation.delete_thread',
    'plugin' => NULL,
  ),
  'moderation.threads.restore' => 
  array (
    'name' => 'moderation.threads.restore',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Moderation\\ModerationThreadController',
      1 => 'restore',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => NULL,
    'prefix_href' => NULL,
    'slug' => '/moderation/threads/{id}/restore',
    'prefix_slug' => '',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\ModerationAuthMiddleware',
    ),
    'permission' => 'moderation.delete_thread',
    'plugin' => NULL,
  ),
  'moderation.threads.batch' => 
  array (
    'name' => 'moderation.threads.batch',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Moderation\\ModerationThreadController',
      1 => 'batch',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => NULL,
    'prefix_href' => NULL,
    'slug' => '/moderation/threads/batch',
    'prefix_slug' => '',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\ModerationAuthMiddleware',
    ),
    'permission' => 'moderation.panel_access',
    'plugin' => NULL,
  ),
);
