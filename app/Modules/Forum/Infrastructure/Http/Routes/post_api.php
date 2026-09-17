<?php

declare(strict_types=1);

return array (
  'api.v1.get.threads.thread_id.posts' => 
  array (
    'name' => 'api.v1.get.threads.thread_id.posts',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'GET',
    ),
    'path' => '/api/v1/threads/{threadId}/posts',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\PostApiController',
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
  'api.v1.get.posts.id' => 
  array (
    'name' => 'api.v1.get.posts.id',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'GET',
    ),
    'path' => '/api/v1/posts/{id}',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\PostApiController',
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
  'api.v1.post.threads.thread_id.posts' => 
  array (
    'name' => 'api.v1.post.threads.thread_id.posts',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'POST',
    ),
    'path' => '/api/v1/threads/{threadId}/posts',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\PostApiController',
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
  'api.v1.put.posts.id' => 
  array (
    'name' => 'api.v1.put.posts.id',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'PUT',
    ),
    'path' => '/api/v1/posts/{id}',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\PostApiController',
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
  'api.v1.delete.posts.id' => 
  array (
    'name' => 'api.v1.delete.posts.id',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'DELETE',
    ),
    'path' => '/api/v1/posts/{id}',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\PostApiController',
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
  'api.v1.get.posts.id.revisions' => 
  array (
    'name' => 'api.v1.get.posts.id.revisions',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'GET',
    ),
    'path' => '/api/v1/posts/{id}/revisions',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\PostApiController',
      1 => 'revisions',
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
  'api.v1.get.posts.id.revisions.rev_id' => 
  array (
    'name' => 'api.v1.get.posts.id.revisions.rev_id',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'GET',
    ),
    'path' => '/api/v1/posts/{id}/revisions/{revId}',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\PostApiController',
      1 => 'revisionDetail',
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
);
