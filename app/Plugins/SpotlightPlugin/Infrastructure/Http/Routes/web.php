<?php

declare(strict_types=1);

return array (
  'api.admin.spotlight' => 
  array (
    'name' => 'api.admin.spotlight',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\SpotlightApiController',
      1 => 'search',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.spotlight',
    'prefix_href' => '',
    'slug' => '/api/v1/admin/spotlight',
    'prefix_slug' => '',
    'middlewares' => 
    array (
    ),
    'permission' => NULL,
    'plugin' => 'spotlight',
  ),
);
