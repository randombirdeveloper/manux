<?php

declare(strict_types=1);

return  [
  'notifications.index' =>
   [
    'name' => 'notifications.index',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Web\\NotificationCenterController',
      1 => 'index',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.notifications',
    'prefix_href' => '',
    'slug' => '/notifications',
    'prefix_slug' => '',
    'middlewares' =>
     [
    ],
    'permission' => null,
    'plugin' => null,
    'navigation' =>
     [
      'notifications' => true,
    ],
  ],
  'notifications.mark_all_read' =>
   [
    'name' => 'notifications.mark_all_read',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Web\\NotificationCenterController',
      1 => 'markAllRead',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.notifications_mark_all_read',
    'prefix_href' => '',
    'slug' => '/notifications/mark-all-read',
    'prefix_slug' => '',
    'middlewares' =>
     [
    ],
    'permission' => null,
    'plugin' => null,
  ],
  'notifications.mark_read' =>
   [
    'name' => 'notifications.mark_read',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Web\\NotificationCenterController',
      1 => 'markRead',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.notifications_mark_read',
    'prefix_href' => '',
    'slug' => '/notifications/mark-read/{id}',
    'prefix_slug' => '',
    'middlewares' =>
     [
    ],
    'permission' => null,
    'plugin' => null,
  ],
  'messages.index' =>
   [
    'name' => 'messages.index',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Web\\DirectMessageWebController',
      1 => 'index',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.messages',
    'prefix_href' => '',
    'slug' => '/messages',
    'prefix_slug' => '',
    'middlewares' =>
     [
    ],
    'permission' => null,
    'plugin' => null,
    'navigation' =>
     [
      'messages' => true,
    ],
  ],
];
