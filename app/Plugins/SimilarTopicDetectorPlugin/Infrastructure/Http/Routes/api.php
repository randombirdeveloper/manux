<?php

declare(strict_types=1);

return  [
  'api.v1.get.topics.similar' =>
   [
    'name' => 'api.v1.get.topics.similar',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'GET',
    ],
    'path' => '/api/v1/topics/similar',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\SimilarTopicApiController',
      1 => 'search',
    ],
    'authenticated' => false,
    'permission' => null,
    'plugin' => 'similar_topics',
    'responses' =>
     [
      'success' =>
       [
        0 => 200,
      ],
      'errors' =>
       [
        0 => 400,
        1 => 404,
        2 => 422,
      ],
    ],
  ],
];
