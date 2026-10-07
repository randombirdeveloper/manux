<?php

declare(strict_types=1);

return  [
  'moderation.reports' =>
   [
    'name' => 'moderation.reports',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Moderation\\ModerationReportController',
      1 => 'index',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => null,
    'prefix_href' => null,
    'slug' => '/moderation/reports',
    'prefix_slug' => '',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\ModerationAuthMiddleware',
    ],
    'permission' => 'moderation.panel_access',
    'plugin' => null,
  ],
  'moderation.reports.show' =>
   [
    'name' => 'moderation.reports.show',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Moderation\\ModerationReportController',
      1 => 'show',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => null,
    'prefix_href' => null,
    'slug' => '/moderation/reports/{id}',
    'prefix_slug' => '',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\ModerationAuthMiddleware',
    ],
    'permission' => 'moderation.panel_access',
    'plugin' => null,
  ],
  'moderation.reports.update' =>
   [
    'name' => 'moderation.reports.update',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Moderation\\ModerationReportController',
      1 => 'update',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => null,
    'prefix_href' => null,
    'slug' => '/moderation/reports/{id}',
    'prefix_slug' => '',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\ModerationAuthMiddleware',
    ],
    'permission' => 'moderation.panel_access',
    'plugin' => null,
  ],
  'moderation.warnings' =>
   [
    'name' => 'moderation.warnings',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Moderation\\ModerationWarningController',
      1 => 'index',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => null,
    'prefix_href' => null,
    'slug' => '/moderation/warnings',
    'prefix_slug' => '',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\ModerationAuthMiddleware',
    ],
    'permission' => 'moderation.warn_user',
    'plugin' => null,
  ],
  'moderation.warnings.store' =>
   [
    'name' => 'moderation.warnings.store',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Moderation\\ModerationWarningController',
      1 => 'store',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => null,
    'prefix_href' => null,
    'slug' => '/moderation/warnings',
    'prefix_slug' => '',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\ModerationAuthMiddleware',
    ],
    'permission' => 'moderation.warn_user',
    'plugin' => null,
  ],
  'moderation.warnings.revoke' =>
   [
    'name' => 'moderation.warnings.revoke',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Moderation\\ModerationWarningController',
      1 => 'revoke',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => null,
    'prefix_href' => null,
    'slug' => '/moderation/warnings/{id}/revoke',
    'prefix_slug' => '',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\ModerationAuthMiddleware',
    ],
    'permission' => 'moderation.warn_user',
    'plugin' => null,
  ],
  'moderation.bans' =>
   [
    'name' => 'moderation.bans',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Moderation\\ModerationBanController',
      1 => 'index',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => null,
    'prefix_href' => null,
    'slug' => '/moderation/bans',
    'prefix_slug' => '',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\ModerationAuthMiddleware',
    ],
    'permission' => 'moderation.panel_access',
    'plugin' => null,
  ],
  'moderation.bans.store' =>
   [
    'name' => 'moderation.bans.store',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Moderation\\ModerationBanController',
      1 => 'store',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => null,
    'prefix_href' => null,
    'slug' => '/moderation/bans',
    'prefix_slug' => '',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\ModerationAuthMiddleware',
    ],
    'permission' => 'moderation.panel_access',
    'plugin' => null,
  ],
  'moderation.bans.revoke' =>
   [
    'name' => 'moderation.bans.revoke',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Moderation\\ModerationBanController',
      1 => 'revoke',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => null,
    'prefix_href' => null,
    'slug' => '/moderation/bans/{id}/revoke',
    'prefix_slug' => '',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\ModerationAuthMiddleware',
    ],
    'permission' => 'moderation.panel_access',
    'plugin' => null,
  ],
  'moderation.audit' =>
   [
    'name' => 'moderation.audit',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Moderation\\ModerationAuditController',
      1 => 'index',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => null,
    'prefix_href' => null,
    'slug' => '/moderation/audit',
    'prefix_slug' => '',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\ModerationAuthMiddleware',
    ],
    'permission' => 'moderation.view_audit',
    'plugin' => null,
  ],
];
