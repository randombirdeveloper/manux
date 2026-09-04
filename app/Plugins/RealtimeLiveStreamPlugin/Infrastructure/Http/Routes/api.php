<?php

declare(strict_types=1);

return array (
  'api.v1.post.realtime.typing' => 
  array (
    'name' => 'api.v1.post.realtime.typing',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'POST',
    ),
    'path' => '/api/v1/realtime/typing',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\RealtimeStreamApiController',
      1 => 'typing',
    ),
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\ApiAuthMiddleware',
    ),
    'authenticated' => false,
    'permission' => NULL,
    'plugin' => 'realtime_stream',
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
  'api.v1.get.realtime.events' => 
  array (
    'name' => 'api.v1.get.realtime.events',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'GET',
    ),
    'path' => '/api/v1/realtime/events/{channel}',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\RealtimeStreamApiController',
      1 => 'events',
    ),
    'authenticated' => false,
    'permission' => NULL,
    'plugin' => 'realtime_stream',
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
  'api.v1.get.realtime.stream' => 
  array (
    'name' => 'api.v1.get.realtime.stream',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'GET',
    ),
    'path' => '/api/v1/realtime/stream/{channel}',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\RealtimeStreamApiController',
      1 => 'stream',
    ),
    'authenticated' => false,
    'permission' => NULL,
    'plugin' => 'realtime_stream',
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
