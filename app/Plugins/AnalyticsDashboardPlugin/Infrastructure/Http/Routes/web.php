<?php

declare(strict_types=1);

return  [
  'admin.analytics' =>
   [
    'name' => 'admin.analytics',
    'callback' =>
     [
      0 => 'App\\Plugins\\AnalyticsDashboardPlugin\\Controllers\\AdminAnalyticsController',
      1 => 'index',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.analytics',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/analytics',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.logs',
    'plugin' => 'analytics_dashboard',
  ],
  'admin.analytics.data' =>
   [
    'name' => 'admin.analytics.data',
    'callback' =>
     [
      0 => 'App\\Plugins\\AnalyticsDashboardPlugin\\Controllers\\AdminAnalyticsController',
      1 => 'data',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.analytics_data',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/analytics/data',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.logs',
    'plugin' => 'analytics_dashboard',
  ],
  'admin.analytics.csv' =>
   [
    'name' => 'admin.analytics.csv',
    'callback' =>
     [
      0 => 'App\\Plugins\\AnalyticsDashboardPlugin\\Controllers\\AdminAnalyticsController',
      1 => 'csv',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.analytics_csv',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/analytics/export.csv',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.logs',
    'plugin' => 'analytics_dashboard',
  ],
];
