<?php

declare(strict_types=1);

return array (
  'admin.builder' => 
  array (
    'name' => 'admin.builder',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Web\\AdminBuilderWebController',
      1 => 'builder',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.builder',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/builder/{slug}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'theme.pagebuilder.use',
    'plugin' => NULL,
  ),
  'admin.webhook_deliveries' => 
  array (
    'name' => 'admin.webhook_deliveries',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminWebhookDeliveryController',
      1 => 'index',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.webhook_deliveries',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/webhook-deliveries',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => NULL,
  ),
  'admin.honeypot.clear' => 
  array (
    'name' => 'admin.honeypot.clear',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminHoneypotController',
      1 => 'clear',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.honeypot_clear',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/honeypot/clear',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.logs',
    'plugin' => NULL,
  ),
  'admin.system' => 
  array (
    'name' => 'admin.system',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminSystemController',
      1 => 'index',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.system',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/system',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => NULL,
  ),
  'admin.maintenance' => 
  array (
    'name' => 'admin.maintenance',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminMaintenanceController',
      1 => 'index',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.maintenance',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/maintenance',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => NULL,
  ),
  'admin.maintenance.cache' => 
  array (
    'name' => 'admin.maintenance.cache',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminMaintenanceController',
      1 => 'clearCache',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.maintenance_cache',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/maintenance/cache',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => NULL,
  ),
  'admin.maintenance.toggle' => 
  array (
    'name' => 'admin.maintenance.toggle',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminMaintenanceController',
      1 => 'toggleMaintenance',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.maintenance_toggle',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/maintenance/toggle',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => NULL,
  ),
  'admin.maintenance.optimize' => 
  array (
    'name' => 'admin.maintenance.optimize',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminMaintenanceController',
      1 => 'optimizeDb',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.maintenance_optimize',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/maintenance/optimize',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => NULL,
  ),
  'admin.maintenance.prune' => 
  array (
    'name' => 'admin.maintenance.prune',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminMaintenanceController',
      1 => 'pruneData',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.maintenance_prune',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/maintenance/prune',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => NULL,
  ),
);
