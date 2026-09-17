<?php

declare(strict_types=1);

return array (
  'admin.private_messages' => 
  array (
    'name' => 'admin.private_messages',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminPrivateMessageController',
      1 => 'index',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.private_messages',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/private-messages',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'pm.view_all',
    'plugin' => NULL,
  ),
  'admin.private_messages.view' => 
  array (
    'name' => 'admin.private_messages.view',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminPrivateMessageController',
      1 => 'view',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.private_messages_view',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/private-messages/view/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'pm.view_all',
    'plugin' => NULL,
  ),
  'admin.notification_templates' => 
  array (
    'name' => 'admin.notification_templates',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminNotificationTemplateController',
      1 => 'index',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.notification_templates',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/notification-templates',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => NULL,
  ),
  'admin.notification_templates.add' => 
  array (
    'name' => 'admin.notification_templates.add',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminNotificationTemplateController',
      1 => 'add',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.notification_templates_add',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/notification-templates/add',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => NULL,
  ),
  'admin.notification_templates.store' => 
  array (
    'name' => 'admin.notification_templates.store',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminNotificationTemplateController',
      1 => 'store',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.notification_templates_store',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/notification-templates',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => NULL,
  ),
  'admin.notification_templates.edit' => 
  array (
    'name' => 'admin.notification_templates.edit',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminNotificationTemplateController',
      1 => 'edit',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.notification_templates_edit',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/notification-templates/edit/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => NULL,
  ),
  'admin.notification_templates.update' => 
  array (
    'name' => 'admin.notification_templates.update',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminNotificationTemplateController',
      1 => 'update',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.notification_templates_update',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/notification-templates/update/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => NULL,
  ),
  'admin.notification_templates.delete' => 
  array (
    'name' => 'admin.notification_templates.delete',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminNotificationTemplateController',
      1 => 'destroy',
    ),
    'methods' => 
    array (
      0 => 'DELETE',
    ),
    'href' => 'routes.notification_templates_delete',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/notification-templates/delete/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => NULL,
  ),
);
