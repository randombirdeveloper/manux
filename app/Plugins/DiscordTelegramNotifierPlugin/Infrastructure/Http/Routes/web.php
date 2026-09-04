<?php

declare(strict_types=1);

return array (
  'admin.bot_notifications' => 
  array (
    'name' => 'admin.bot_notifications',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminBotNotificationController',
      1 => 'index',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.bot_notifications',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/bot-notifications',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => 'bot_notifier',
  ),
  'admin.bot_notifications.save' => 
  array (
    'name' => 'admin.bot_notifications.save',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminBotNotificationController',
      1 => 'save',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.bot_notifications_save',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/bot-notifications/save',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => 'bot_notifier',
  ),
  'admin.bot_notifications.test' => 
  array (
    'name' => 'admin.bot_notifications.test',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminBotNotificationController',
      1 => 'testSend',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.bot_notifications_test',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/bot-notifications/test',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => 'bot_notifier',
  ),
);
