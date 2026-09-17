<?php

declare(strict_types=1);

return array (
  'healthz' => 
  array (
    'name' => 'healthz',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\HealthController',
      1 => 'healthz',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.healthz',
    'prefix_href' => '',
    'slug' => '/healthz',
    'prefix_slug' => '',
    'middlewares' => 
    array (
    ),
    'permission' => NULL,
    'plugin' => NULL,
  ),
  'readyz' => 
  array (
    'name' => 'readyz',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\HealthController',
      1 => 'readyz',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.readyz',
    'prefix_href' => '',
    'slug' => '/readyz',
    'prefix_slug' => '',
    'middlewares' => 
    array (
    ),
    'permission' => NULL,
    'plugin' => NULL,
  ),
  'metrics' => 
  array (
    'name' => 'metrics',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\MetricsController',
      1 => 'index',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.metrics',
    'prefix_href' => '',
    'slug' => '/metrics',
    'prefix_slug' => '',
    'middlewares' => 
    array (
    ),
    'permission' => NULL,
    'plugin' => NULL,
  ),
);
