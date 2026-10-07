<?php

declare(strict_types=1);

return  [
  'healthz' =>
   [
    'name' => 'healthz',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\HealthController',
      1 => 'healthz',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.healthz',
    'prefix_href' => '',
    'slug' => '/healthz',
    'prefix_slug' => '',
    'middlewares' =>
     [
    ],
    'permission' => null,
    'plugin' => null,
  ],
  'readyz' =>
   [
    'name' => 'readyz',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\HealthController',
      1 => 'readyz',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.readyz',
    'prefix_href' => '',
    'slug' => '/readyz',
    'prefix_slug' => '',
    'middlewares' =>
     [
    ],
    'permission' => null,
    'plugin' => null,
  ],
  'metrics' =>
   [
    'name' => 'metrics',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\MetricsController',
      1 => 'index',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.metrics',
    'prefix_href' => '',
    'slug' => '/metrics',
    'prefix_slug' => '',
    'middlewares' =>
     [
    ],
    'permission' => null,
    'plugin' => null,
  ],
];
