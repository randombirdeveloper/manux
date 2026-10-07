<?php

declare(strict_types=1);

return  [
  'api.v1.post.realtime.typing' =>
   [
    'name' => 'api.v1.post.realtime.typing',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'POST',
    ],
    'path' => '/api/v1/realtime/typing',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\RealtimeStreamApiController',
      1 => 'typing',
    ],
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\ApiAuthMiddleware',
    ],
    'authenticated' => false,
    'permission' => null,
    'plugin' => 'realtime_stream',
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
  'api.v1.get.realtime.events' =>
   [
    'name' => 'api.v1.get.realtime.events',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'GET',
    ],
    'path' => '/api/v1/realtime/events/{channel}',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\RealtimeStreamApiController',
      1 => 'events',
    ],
    'authenticated' => false,
    'permission' => null,
    'plugin' => 'realtime_stream',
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
  'api.v1.get.realtime.stream' =>
   [
    'name' => 'api.v1.get.realtime.stream',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'GET',
    ],
    'path' => '/api/v1/realtime/stream/{channel}',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\RealtimeStreamApiController',
      1 => 'stream',
    ],
    'authenticated' => false,
    'permission' => null,
    'plugin' => 'realtime_stream',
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
