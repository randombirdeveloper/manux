<?php

declare(strict_types=1);

return  [
  'api.v1.get.push.key' =>
   [
    'name' => 'api.v1.get.push.key',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'GET',
    ],
    'path' => '/api/v1/push/key',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\WebPushApiController',
      1 => 'key',
    ],
    'authenticated' => false,
    'permission' => null,
    'plugin' => 'web_push',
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
  'api.v1.post.push.subscribe' =>
   [
    'name' => 'api.v1.post.push.subscribe',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'POST',
    ],
    'path' => '/api/v1/push/subscribe',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\WebPushApiController',
      1 => 'subscribe',
    ],
    'authenticated' => true,
    'permission' => null,
    'plugin' => 'web_push',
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
        3 => 401,
      ],
    ],
  ],
  'api.v1.post.push.unsubscribe' =>
   [
    'name' => 'api.v1.post.push.unsubscribe',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'POST',
    ],
    'path' => '/api/v1/push/unsubscribe',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\WebPushApiController',
      1 => 'unsubscribe',
    ],
    'authenticated' => true,
    'permission' => null,
    'plugin' => 'web_push',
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
        3 => 401,
      ],
    ],
  ],
];
