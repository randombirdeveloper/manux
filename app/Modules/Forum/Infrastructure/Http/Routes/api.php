<?php

declare(strict_types=1);

return array (
  'api.v1.get.categories' => 
  array (
    'name' => 'api.v1.get.categories',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'GET',
    ),
    'path' => '/api/v1/categories',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\CategoryApiController',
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
  'api.v1.get.categories.id' => 
  array (
    'name' => 'api.v1.get.categories.id',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'GET',
    ),
    'path' => '/api/v1/categories/{id}',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\CategoryApiController',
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
  'api.v1.get.tags' => 
  array (
    'name' => 'api.v1.get.tags',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'GET',
    ),
    'path' => '/api/v1/tags',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\TagApiController',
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
  'api.v1.post.categories' => 
  array (
    'name' => 'api.v1.post.categories',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'POST',
    ),
    'path' => '/api/v1/categories',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\CategoryApiController',
      1 => 'store',
    ),
    'authenticated' => true,
    'permission' => 'category.create',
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
        4 => 403,
      ),
    ),
  ),
  'api.v1.put.categories.id' => 
  array (
    'name' => 'api.v1.put.categories.id',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'PUT',
    ),
    'path' => '/api/v1/categories/{id}',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\CategoryApiController',
      1 => 'update',
    ),
    'authenticated' => true,
    'permission' => 'category.edit',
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
  'api.v1.delete.categories.id' => 
  array (
    'name' => 'api.v1.delete.categories.id',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'DELETE',
    ),
    'path' => '/api/v1/categories/{id}',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\CategoryApiController',
      1 => 'delete',
    ),
    'authenticated' => true,
    'permission' => 'category.delete',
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
  'api.v1.post.tags' => 
  array (
    'name' => 'api.v1.post.tags',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'POST',
    ),
    'path' => '/api/v1/tags',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\TagApiController',
      1 => 'store',
    ),
    'authenticated' => true,
    'permission' => 'category.create',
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
        4 => 403,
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
