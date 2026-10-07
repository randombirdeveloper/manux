<?php

declare(strict_types=1);

return  [
  'admin.contact' =>
   [
    'name' => 'admin.contact',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminContactController',
      1 => 'index',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.contact',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/contact',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'settings.view',
    'plugin' => null,
  ],
  'admin.contact.store' =>
   [
    'name' => 'admin.contact.store',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminContactController',
      1 => 'store',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.contact_store',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/contact',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'settings.edit',
    'plugin' => null,
  ],
  'admin.audit' =>
   [
    'name' => 'admin.audit',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminAuditController',
      1 => 'index',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.audit',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/audit',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.logs',
    'plugin' => null,
  ],
  'admin.logs' =>
   [
    'name' => 'admin.logs',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminLogController',
      1 => 'index',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.logs',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/logs',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.logs',
    'plugin' => null,
  ],
  'admin.audit.view' =>
   [
    'name' => 'admin.audit.view',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminAuditController',
      1 => 'view',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.audit_view',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/audit/view/{id}',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.logs',
    'plugin' => null,
  ],
  'admin.logs.download' =>
   [
    'name' => 'admin.logs.download',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminLogController',
      1 => 'download',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.logs_download',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/logs/download',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.logs',
    'plugin' => null,
  ],
];
