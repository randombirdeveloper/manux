<?php

declare(strict_types=1);

return array (
  'api.v1.get.push.key' => 
  array (
    'name' => 'api.v1.get.push.key',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'GET',
    ),
    'path' => '/api/v1/push/key',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\WebPushApiController',
      1 => 'key',
    ),
    'authenticated' => false,
    'permission' => NULL,
    'plugin' => 'web_push',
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
  'api.v1.post.push.subscribe' => 
  array (
    'name' => 'api.v1.post.push.subscribe',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'POST',
    ),
    'path' => '/api/v1/push/subscribe',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\WebPushApiController',
      1 => 'subscribe',
    ),
    'authenticated' => true,
    'permission' => NULL,
    'plugin' => 'web_push',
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
        3 => 401,
      ),
    ),
  ),
  'api.v1.post.push.unsubscribe' => 
  array (
    'name' => 'api.v1.post.push.unsubscribe',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'POST',
    ),
    'path' => '/api/v1/push/unsubscribe',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\WebPushApiController',
      1 => 'unsubscribe',
    ),
    'authenticated' => true,
    'permission' => NULL,
    'plugin' => 'web_push',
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
        3 => 401,
      ),
    ),
  ),
);
