<?php

declare(strict_types=1);

return  [
  'admin.mail_templates' =>
   [
    'name' => 'admin.mail_templates',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminMailTemplateController',
      1 => 'index',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.mail_templates',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/mail-templates',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.settings',
    'plugin' => null,
  ],
  'admin.mail_templates.create' =>
   [
    'name' => 'admin.mail_templates.create',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminMailTemplateController',
      1 => 'create',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.mail_templates_create',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/mail-templates',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.settings',
    'plugin' => null,
  ],
  'admin.mail_templates.edit' =>
   [
    'name' => 'admin.mail_templates.edit',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminMailTemplateController',
      1 => 'edit',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.mail_templates_edit',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/mail-templates/{id}/edit',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.settings',
    'plugin' => null,
  ],
  'admin.mail_templates.draft' =>
   [
    'name' => 'admin.mail_templates.draft',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminMailTemplateController',
      1 => 'saveDraft',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.mail_templates_draft',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/mail-templates/{id}/draft',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.settings',
    'plugin' => null,
  ],
  'admin.mail_templates.publish' =>
   [
    'name' => 'admin.mail_templates.publish',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminMailTemplateController',
      1 => 'publish',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.mail_templates_publish',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/mail-templates/{id}/publish',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.settings',
    'plugin' => null,
  ],
  'admin.mail_templates.duplicate' =>
   [
    'name' => 'admin.mail_templates.duplicate',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminMailTemplateController',
      1 => 'duplicate',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.mail_templates_duplicate',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/mail-templates/{id}/duplicate',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.settings',
    'plugin' => null,
  ],
  'admin.mail_templates.delete' =>
   [
    'name' => 'admin.mail_templates.delete',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminMailTemplateController',
      1 => 'delete',
    ],
    'methods' =>
     [
      0 => 'DELETE',
    ],
    'href' => 'routes.mail_templates_delete',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/mail-templates/{id}/delete',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.settings',
    'plugin' => null,
  ],
  'admin.mail_templates.assign' =>
   [
    'name' => 'admin.mail_templates.assign',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminMailTemplateController',
      1 => 'assign',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.mail_templates_assign',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/mail-templates/assign',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.settings',
    'plugin' => null,
  ],
  'admin.mail_templates.preview' =>
   [
    'name' => 'admin.mail_templates.preview',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminMailTemplateController',
      1 => 'preview',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.mail_templates_preview',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/mail-templates/preview',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.settings',
    'plugin' => null,
  ],
  'admin.mail_templates.send_test' =>
   [
    'name' => 'admin.mail_templates.send_test',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminMailTemplateController',
      1 => 'sendTest',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.mail_templates_send_test',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/mail-templates/test-send',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.settings',
    'plugin' => null,
  ],
];
