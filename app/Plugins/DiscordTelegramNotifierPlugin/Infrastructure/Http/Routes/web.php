<?php

declare(strict_types=1);

return  [
  'admin.bot_notifications' =>
   [
    'name' => 'admin.bot_notifications',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminBotNotificationController',
      1 => 'index',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.bot_notifications',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/bot-notifications',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.settings',
    'plugin' => 'bot_notifier',
  ],
  'admin.bot_notifications.save' =>
   [
    'name' => 'admin.bot_notifications.save',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminBotNotificationController',
      1 => 'save',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.bot_notifications_save',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/bot-notifications/save',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.settings',
    'plugin' => 'bot_notifier',
  ],
  'admin.bot_notifications.test' =>
   [
    'name' => 'admin.bot_notifications.test',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminBotNotificationController',
      1 => 'testSend',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.bot_notifications_test',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/bot-notifications/test',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.settings',
    'plugin' => 'bot_notifier',
  ],
];
