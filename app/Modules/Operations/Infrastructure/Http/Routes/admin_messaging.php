<?php

declare(strict_types=1);

return  [
  'admin.private_messages' =>
   [
    'name' => 'admin.private_messages',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminPrivateMessageController',
      1 => 'index',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.private_messages',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/private-messages',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'pm.view_all',
    'plugin' => null,
  ],
  'admin.private_messages.view' =>
   [
    'name' => 'admin.private_messages.view',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminPrivateMessageController',
      1 => 'view',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.private_messages_view',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/private-messages/view/{id}',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'pm.view_all',
    'plugin' => null,
  ],
  'admin.notification_templates' =>
   [
    'name' => 'admin.notification_templates',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminNotificationTemplateController',
      1 => 'index',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.notification_templates',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/notification-templates',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.settings',
    'plugin' => null,
  ],
  'admin.notification_templates.add' =>
   [
    'name' => 'admin.notification_templates.add',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminNotificationTemplateController',
      1 => 'add',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.notification_templates_add',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/notification-templates/add',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.settings',
    'plugin' => null,
  ],
  'admin.notification_templates.store' =>
   [
    'name' => 'admin.notification_templates.store',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminNotificationTemplateController',
      1 => 'store',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.notification_templates_store',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/notification-templates',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.settings',
    'plugin' => null,
  ],
  'admin.notification_templates.edit' =>
   [
    'name' => 'admin.notification_templates.edit',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminNotificationTemplateController',
      1 => 'edit',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.notification_templates_edit',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/notification-templates/edit/{id}',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.settings',
    'plugin' => null,
  ],
  'admin.notification_templates.update' =>
   [
    'name' => 'admin.notification_templates.update',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminNotificationTemplateController',
      1 => 'update',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.notification_templates_update',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/notification-templates/update/{id}',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.settings',
    'plugin' => null,
  ],
  'admin.notification_templates.delete' =>
   [
    'name' => 'admin.notification_templates.delete',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminNotificationTemplateController',
      1 => 'destroy',
    ],
    'methods' =>
     [
      0 => 'DELETE',
    ],
    'href' => 'routes.notification_templates_delete',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/notification-templates/delete/{id}',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.settings',
    'plugin' => null,
  ],
];
