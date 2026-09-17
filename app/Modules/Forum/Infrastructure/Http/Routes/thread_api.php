<?php

declare(strict_types=1);

return array (
  'api.v1.get.threads' => 
  array (
    'name' => 'api.v1.get.threads',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'GET',
    ),
    'path' => '/api/v1/threads',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\ThreadApiController',
      1 => 'index',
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
  'api.v1.get.threads.id' => 
  array (
    'name' => 'api.v1.get.threads.id',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'GET',
    ),
    'path' => '/api/v1/threads/{id}',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\ThreadApiController',
      1 => 'show',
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
  'api.v1.post.threads' => 
  array (
    'name' => 'api.v1.post.threads',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'POST',
    ),
    'path' => '/api/v1/threads',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\ThreadApiController',
      1 => 'store',
    ),
    'authenticated' => true,
    'permission' => NULL,
    'responses' => 
    array (
      'success' => 
      array (
        0 => 201,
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
  'api.v1.put.threads.id' => 
  array (
    'name' => 'api.v1.put.threads.id',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'PUT',
    ),
    'path' => '/api/v1/threads/{id}',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\ThreadApiController',
      1 => 'update',
    ),
    'authenticated' => true,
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
        3 => 401,
      ),
    ),
  ),
  'api.v1.delete.threads.id' => 
  array (
    'name' => 'api.v1.delete.threads.id',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'DELETE',
    ),
    'path' => '/api/v1/threads/{id}',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\ThreadApiController',
      1 => 'delete',
    ),
    'authenticated' => true,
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
        3 => 401,
      ),
    ),
  ),
  'api.v1.post.threads.id.lock' => 
  array (
    'name' => 'api.v1.post.threads.id.lock',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'POST',
    ),
    'path' => '/api/v1/threads/{id}/lock',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\ThreadApiController',
      1 => 'lock',
    ),
    'authenticated' => true,
    'permission' => 'thread.lock',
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
        4 => 403,
      ),
    ),
  ),
  'api.v1.post.threads.id.pin' => 
  array (
    'name' => 'api.v1.post.threads.id.pin',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'POST',
    ),
    'path' => '/api/v1/threads/{id}/pin',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\ThreadApiController',
      1 => 'pin',
    ),
    'authenticated' => true,
    'permission' => 'thread.pin',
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
        4 => 403,
      ),
    ),
  ),
  'api.v1.post.threads.thread_id.bookmark' => 
  array (
    'name' => 'api.v1.post.threads.thread_id.bookmark',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'POST',
    ),
    'path' => '/api/v1/threads/{threadId}/bookmark',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\BookmarkApiController',
      1 => 'toggle',
    ),
    'authenticated' => true,
    'permission' => NULL,
    'responses' => 
    array (
      'success' => 
      array (
        0 => 200,
        1 => 201,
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
  'api.v1.post.threads.thread_id.subscribe' => 
  array (
    'name' => 'api.v1.post.threads.thread_id.subscribe',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'POST',
    ),
    'path' => '/api/v1/threads/{threadId}/subscribe',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\SubscriptionApiController',
      1 => 'toggle',
    ),
    'authenticated' => true,
    'permission' => NULL,
    'responses' => 
    array (
      'success' => 
      array (
        0 => 200,
        1 => 201,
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
