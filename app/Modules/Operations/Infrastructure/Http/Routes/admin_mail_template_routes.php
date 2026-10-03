<?php

declare(strict_types=1);

return array (
  'admin.mail_templates' =>
  array (
    'name' => 'admin.mail_templates',
    'callback' =>
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminMailTemplateController',
      1 => 'index',
    ),
    'methods' =>
    array (
      0 => 'GET',
    ),
    'href' => 'routes.mail_templates',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/mail-templates',
    'prefix_slug' => '/admin',
    'middlewares' =>
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => NULL,
  ),
  'admin.mail_templates.create' =>
  array (
    'name' => 'admin.mail_templates.create',
    'callback' =>
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminMailTemplateController',
      1 => 'create',
    ),
    'methods' =>
    array (
      0 => 'POST',
    ),
    'href' => 'routes.mail_templates_create',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/mail-templates',
    'prefix_slug' => '/admin',
    'middlewares' =>
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => NULL,
  ),
  'admin.mail_templates.edit' =>
  array (
    'name' => 'admin.mail_templates.edit',
    'callback' =>
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminMailTemplateController',
      1 => 'edit',
    ),
    'methods' =>
    array (
      0 => 'GET',
    ),
    'href' => 'routes.mail_templates_edit',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/mail-templates/{id}/edit',
    'prefix_slug' => '/admin',
    'middlewares' =>
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => NULL,
  ),
  'admin.mail_templates.draft' =>
  array (
    'name' => 'admin.mail_templates.draft',
    'callback' =>
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminMailTemplateController',
      1 => 'saveDraft',
    ),
    'methods' =>
    array (
      0 => 'POST',
    ),
    'href' => 'routes.mail_templates_draft',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/mail-templates/{id}/draft',
    'prefix_slug' => '/admin',
    'middlewares' =>
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => NULL,
  ),
  'admin.mail_templates.publish' =>
  array (
    'name' => 'admin.mail_templates.publish',
    'callback' =>
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminMailTemplateController',
      1 => 'publish',
    ),
    'methods' =>
    array (
      0 => 'POST',
    ),
    'href' => 'routes.mail_templates_publish',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/mail-templates/{id}/publish',
    'prefix_slug' => '/admin',
    'middlewares' =>
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => NULL,
  ),
  'admin.mail_templates.duplicate' =>
  array (
    'name' => 'admin.mail_templates.duplicate',
    'callback' =>
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminMailTemplateController',
      1 => 'duplicate',
    ),
    'methods' =>
    array (
      0 => 'POST',
    ),
    'href' => 'routes.mail_templates_duplicate',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/mail-templates/{id}/duplicate',
    'prefix_slug' => '/admin',
    'middlewares' =>
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => NULL,
  ),
  'admin.mail_templates.delete' =>
  array (
    'name' => 'admin.mail_templates.delete',
    'callback' =>
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminMailTemplateController',
      1 => 'delete',
    ),
    'methods' =>
    array (
      0 => 'DELETE',
    ),
    'href' => 'routes.mail_templates_delete',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/mail-templates/{id}/delete',
    'prefix_slug' => '/admin',
    'middlewares' =>
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => NULL,
  ),
  'admin.mail_templates.assign' =>
  array (
    'name' => 'admin.mail_templates.assign',
    'callback' =>
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminMailTemplateController',
      1 => 'assign',
    ),
    'methods' =>
    array (
      0 => 'POST',
    ),
    'href' => 'routes.mail_templates_assign',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/mail-templates/assign',
    'prefix_slug' => '/admin',
    'middlewares' =>
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => NULL,
  ),
  'admin.mail_templates.preview' =>
  array (
    'name' => 'admin.mail_templates.preview',
    'callback' =>
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminMailTemplateController',
      1 => 'preview',
    ),
    'methods' =>
    array (
      0 => 'POST',
    ),
    'href' => 'routes.mail_templates_preview',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/mail-templates/preview',
    'prefix_slug' => '/admin',
    'middlewares' =>
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => NULL,
  ),
  'admin.mail_templates.send_test' =>
  array (
    'name' => 'admin.mail_templates.send_test',
    'callback' =>
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminMailTemplateController',
      1 => 'sendTest',
    ),
    'methods' =>
    array (
      0 => 'POST',
    ),
    'href' => 'routes.mail_templates_send_test',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/mail-templates/test-send',
    'prefix_slug' => '/admin',
    'middlewares' =>
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => NULL,
  ),
);
