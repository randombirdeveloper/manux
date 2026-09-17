<?php

declare(strict_types=1);

return array (
  'admin.contact' => 
  array (
    'name' => 'admin.contact',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminContactController',
      1 => 'index',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.contact',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/contact',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'settings.view',
    'plugin' => NULL,
  ),
  'admin.contact.store' => 
  array (
    'name' => 'admin.contact.store',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminContactController',
      1 => 'store',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.contact_store',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/contact',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'settings.edit',
    'plugin' => NULL,
  ),
  'admin.audit' => 
  array (
    'name' => 'admin.audit',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminAuditController',
      1 => 'index',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.audit',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/audit',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.logs',
    'plugin' => NULL,
  ),
  'admin.logs' => 
  array (
    'name' => 'admin.logs',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminLogController',
      1 => 'index',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.logs',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/logs',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.logs',
    'plugin' => NULL,
  ),
  'admin.audit.view' => 
  array (
    'name' => 'admin.audit.view',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminAuditController',
      1 => 'view',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.audit_view',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/audit/view/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.logs',
    'plugin' => NULL,
  ),
  'admin.logs.download' => 
  array (
    'name' => 'admin.logs.download',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminLogController',
      1 => 'download',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.logs_download',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/logs/download',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.logs',
    'plugin' => NULL,
  ),
);
