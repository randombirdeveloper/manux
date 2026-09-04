<?php

declare(strict_types=1);

return array (
  'api.v1.get.topics.similar' => 
  array (
    'name' => 'api.v1.get.topics.similar',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'GET',
    ),
    'path' => '/api/v1/topics/similar',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\SimilarTopicApiController',
      1 => 'search',
    ),
    'authenticated' => false,
    'permission' => NULL,
    'plugin' => 'similar_topics',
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
