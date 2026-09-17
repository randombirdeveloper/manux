<?php

declare(strict_types=1);

return array (
  'moderation.reports' => 
  array (
    'name' => 'moderation.reports',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Moderation\\ModerationReportController',
      1 => 'index',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => NULL,
    'prefix_href' => NULL,
    'slug' => '/moderation/reports',
    'prefix_slug' => '',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\ModerationAuthMiddleware',
    ),
    'permission' => 'moderation.panel_access',
    'plugin' => NULL,
  ),
  'moderation.reports.show' => 
  array (
    'name' => 'moderation.reports.show',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Moderation\\ModerationReportController',
      1 => 'show',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => NULL,
    'prefix_href' => NULL,
    'slug' => '/moderation/reports/{id}',
    'prefix_slug' => '',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\ModerationAuthMiddleware',
    ),
    'permission' => 'moderation.panel_access',
    'plugin' => NULL,
  ),
  'moderation.reports.update' => 
  array (
    'name' => 'moderation.reports.update',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Moderation\\ModerationReportController',
      1 => 'update',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => NULL,
    'prefix_href' => NULL,
    'slug' => '/moderation/reports/{id}',
    'prefix_slug' => '',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\ModerationAuthMiddleware',
    ),
    'permission' => 'moderation.panel_access',
    'plugin' => NULL,
  ),
  'moderation.warnings' => 
  array (
    'name' => 'moderation.warnings',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Moderation\\ModerationWarningController',
      1 => 'index',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => NULL,
    'prefix_href' => NULL,
    'slug' => '/moderation/warnings',
    'prefix_slug' => '',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\ModerationAuthMiddleware',
    ),
    'permission' => 'moderation.warn_user',
    'plugin' => NULL,
  ),
  'moderation.warnings.store' => 
  array (
    'name' => 'moderation.warnings.store',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Moderation\\ModerationWarningController',
      1 => 'store',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => NULL,
    'prefix_href' => NULL,
    'slug' => '/moderation/warnings',
    'prefix_slug' => '',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\ModerationAuthMiddleware',
    ),
    'permission' => 'moderation.warn_user',
    'plugin' => NULL,
  ),
  'moderation.warnings.revoke' => 
  array (
    'name' => 'moderation.warnings.revoke',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Moderation\\ModerationWarningController',
      1 => 'revoke',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => NULL,
    'prefix_href' => NULL,
    'slug' => '/moderation/warnings/{id}/revoke',
    'prefix_slug' => '',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\ModerationAuthMiddleware',
    ),
    'permission' => 'moderation.warn_user',
    'plugin' => NULL,
  ),
  'moderation.bans' => 
  array (
    'name' => 'moderation.bans',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Moderation\\ModerationBanController',
      1 => 'index',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => NULL,
    'prefix_href' => NULL,
    'slug' => '/moderation/bans',
    'prefix_slug' => '',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\ModerationAuthMiddleware',
    ),
    'permission' => 'moderation.panel_access',
    'plugin' => NULL,
  ),
  'moderation.bans.store' => 
  array (
    'name' => 'moderation.bans.store',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Moderation\\ModerationBanController',
      1 => 'store',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => NULL,
    'prefix_href' => NULL,
    'slug' => '/moderation/bans',
    'prefix_slug' => '',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\ModerationAuthMiddleware',
    ),
    'permission' => 'moderation.panel_access',
    'plugin' => NULL,
  ),
  'moderation.bans.revoke' => 
  array (
    'name' => 'moderation.bans.revoke',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Moderation\\ModerationBanController',
      1 => 'revoke',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => NULL,
    'prefix_href' => NULL,
    'slug' => '/moderation/bans/{id}/revoke',
    'prefix_slug' => '',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\ModerationAuthMiddleware',
    ),
    'permission' => 'moderation.panel_access',
    'plugin' => NULL,
  ),
  'moderation.audit' => 
  array (
    'name' => 'moderation.audit',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Moderation\\ModerationAuditController',
      1 => 'index',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => NULL,
    'prefix_href' => NULL,
    'slug' => '/moderation/audit',
    'prefix_slug' => '',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\ModerationAuthMiddleware',
    ),
    'permission' => 'moderation.view_audit',
    'plugin' => NULL,
  ),
);
