<?php

declare(strict_types=1);

return  [
  'admin.builder' =>
   [
    'name' => 'admin.builder',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Web\\AdminBuilderWebController',
      1 => 'builder',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.builder',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/builder/{slug}',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'theme.pagebuilder.use',
    'plugin' => null,
  ],
  'admin.webhook_deliveries' =>
   [
    'name' => 'admin.webhook_deliveries',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminWebhookDeliveryController',
      1 => 'index',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.webhook_deliveries',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/webhook-deliveries',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.settings',
    'plugin' => null,
  ],
  'admin.honeypot.clear' =>
   [
    'name' => 'admin.honeypot.clear',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminHoneypotController',
      1 => 'clear',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.honeypot_clear',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/honeypot/clear',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.logs',
    'plugin' => null,
  ],
  'admin.system' =>
   [
    'name' => 'admin.system',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminSystemController',
      1 => 'index',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.system',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/system',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.settings',
    'plugin' => null,
  ],
  'admin.maintenance' =>
   [
    'name' => 'admin.maintenance',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminMaintenanceController',
      1 => 'index',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.maintenance',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/maintenance',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.settings',
    'plugin' => null,
  ],
  'admin.maintenance.cache' =>
   [
    'name' => 'admin.maintenance.cache',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminMaintenanceController',
      1 => 'clearCache',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.maintenance_cache',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/maintenance/cache',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.settings',
    'plugin' => null,
  ],
  'admin.maintenance.toggle' =>
   [
    'name' => 'admin.maintenance.toggle',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminMaintenanceController',
      1 => 'toggleMaintenance',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.maintenance_toggle',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/maintenance/toggle',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.settings',
    'plugin' => null,
  ],
  'admin.maintenance.optimize' =>
   [
    'name' => 'admin.maintenance.optimize',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminMaintenanceController',
      1 => 'optimizeDb',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.maintenance_optimize',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/maintenance/optimize',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.settings',
    'plugin' => null,
  ],
  'admin.maintenance.prune' =>
   [
    'name' => 'admin.maintenance.prune',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminMaintenanceController',
      1 => 'pruneData',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.maintenance_prune',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/maintenance/prune',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.settings',
    'plugin' => null,
  ],
  'admin.maintenance.poster.upload' =>
   [
    'name' => 'admin.maintenance.poster.upload',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminMaintenanceController',
      1 => 'uploadPoster',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.maintenance_poster_upload',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/maintenance/poster/upload',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.settings',
    'plugin' => null,
  ],
  'admin.maintenance.poster.delete' => [
    'name' => 'admin.maintenance.poster.delete',
    'callback' => ['App\\Http\\Controllers\\Admin\\AdminMaintenanceController', 'deletePoster'],
    'methods' => ['DELETE'],
    'href' => 'routes.maintenance_poster_delete',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/maintenance/poster/delete',
    'prefix_slug' => '/admin',
    'middlewares' => ['App\\Http\\Middlewares\\AdminAuthMiddleware'],
    'permission' => 'system.settings',
    'plugin' => null,
  ],
  'admin.maintenance.poster.reset' => [
    'name' => 'admin.maintenance.poster.reset',
    'callback' => ['App\\Http\\Controllers\\Admin\\AdminMaintenanceController', 'resetPosters'],
    'methods' => ['POST'],
    'href' => 'routes.maintenance_poster_reset',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/maintenance/poster/reset',
    'prefix_slug' => '/admin',
    'middlewares' => ['App\\Http\\Middlewares\\AdminAuthMiddleware'],
    'permission' => 'system.settings',
    'plugin' => null,
  ],
  'admin.maintenance.preview' => [
    'name' => 'admin.maintenance.preview',
    'callback' => ['App\\Http\\Controllers\\Web\\MaintenancePreviewWebController', 'show'],
    'methods' => ['GET'],
    'href' => 'routes.maintenance_preview',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/maintenance/preview',
    'prefix_slug' => '/admin',
    'middlewares' => ['App\\Http\\Middlewares\\AdminAuthMiddleware'],
    'permission' => 'system.settings',
    'plugin' => null,
  ],
];

