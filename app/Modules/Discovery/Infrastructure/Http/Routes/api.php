<?php

declare(strict_types=1);

return array (
  'api.v1.get.search.instant' => 
  array (
    'name' => 'api.v1.get.search.instant',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'GET',
    ),
    'path' => '/api/v1/search/instant',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\InstantSearchApiController',
      1 => 'search',
    ),
    'authenticated' => false,
    'permission' => NULL,
    'responses' => 
    array (
      'success' => 
      array (
        0 => 200,
      ),
      'errors' => 
      array (
        0 => 400,
        1 => 404,
        2 => 422,
      ),
    ),
  ),
);
