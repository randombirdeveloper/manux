<?php

declare(strict_types=1);

return array (
  'admin.analytics' => 
  array (
    'name' => 'admin.analytics',
    'callback' => 
    array (
      0 => 'App\\Plugins\\AnalyticsDashboardPlugin\\Controllers\\AdminAnalyticsController',
      1 => 'index',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.analytics',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/analytics',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.logs',
    'plugin' => 'analytics_dashboard',
  ),
  'admin.analytics.data' => 
  array (
    'name' => 'admin.analytics.data',
    'callback' => 
    array (
      0 => 'App\\Plugins\\AnalyticsDashboardPlugin\\Controllers\\AdminAnalyticsController',
      1 => 'data',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.analytics_data',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/analytics/data',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.logs',
    'plugin' => 'analytics_dashboard',
  ),
  'admin.analytics.csv' => 
  array (
    'name' => 'admin.analytics.csv',
    'callback' => 
    array (
      0 => 'App\\Plugins\\AnalyticsDashboardPlugin\\Controllers\\AdminAnalyticsController',
      1 => 'csv',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.analytics_csv',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/analytics/export.csv',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.logs',
    'plugin' => 'analytics_dashboard',
  ),
);
