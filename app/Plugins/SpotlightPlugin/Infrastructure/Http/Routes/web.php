<?php

declare(strict_types=1);

return  [
  'api.admin.spotlight' =>
   [
    'name' => 'api.admin.spotlight',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\SpotlightApiController',
      1 => 'search',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.spotlight',
    'prefix_href' => '',
    'slug' => '/api/v1/admin/spotlight',
    'path' => '/api/v1/admin/spotlight',
    'prefix_slug' => '',
    'middlewares' =>
     [
    ],
    'permission' => null,
    'plugin' => 'spotlight',
  ],
];
