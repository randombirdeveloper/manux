<?php

declare(strict_types=1);

return array (
  'notifications.index' => 
  array (
    'name' => 'notifications.index',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Web\\NotificationCenterController',
      1 => 'index',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.notifications',
    'prefix_href' => '',
    'slug' => '/notifications',
    'prefix_slug' => '',
    'middlewares' => 
    array (
    ),
    'permission' => NULL,
    'plugin' => NULL,
    'navigation' => 
    array (
      'notifications' => true,
    ),
  ),
  'notifications.mark_all_read' => 
  array (
    'name' => 'notifications.mark_all_read',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Web\\NotificationCenterController',
      1 => 'markAllRead',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.notifications_mark_all_read',
    'prefix_href' => '',
    'slug' => '/notifications/mark-all-read',
    'prefix_slug' => '',
    'middlewares' => 
    array (
    ),
    'permission' => NULL,
    'plugin' => NULL,
  ),
  'notifications.mark_read' => 
  array (
    'name' => 'notifications.mark_read',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Web\\NotificationCenterController',
      1 => 'markRead',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.notifications_mark_read',
    'prefix_href' => '',
    'slug' => '/notifications/mark-read/{id}',
    'prefix_slug' => '',
    'middlewares' => 
    array (
    ),
    'permission' => NULL,
    'plugin' => NULL,
  ),
  'messages.index' => 
  array (
    'name' => 'messages.index',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Web\\DirectMessageWebController',
      1 => 'index',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.messages',
    'prefix_href' => '',
    'slug' => '/messages',
    'prefix_slug' => '',
    'middlewares' => 
    array (
    ),
    'permission' => NULL,
    'plugin' => NULL,
    'navigation' => 
    array (
      'messages' => true,
    ),
  ),
);
