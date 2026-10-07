<?php

declare(strict_types=1);

return  [
  'api.v1.get.threads.thread_id.posts' =>
   [
    'name' => 'api.v1.get.threads.thread_id.posts',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'GET',
    ],
    'path' => '/api/v1/threads/{threadId}/posts',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\PostApiController',
      1 => 'index',
    ],
    'authenticated' => false,
    'permission' => null,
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
  'api.v1.get.posts.id' =>
   [
    'name' => 'api.v1.get.posts.id',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'GET',
    ],
    'path' => '/api/v1/posts/{id}',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\PostApiController',
      1 => 'show',
    ],
    'authenticated' => false,
    'permission' => null,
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
  'api.v1.post.threads.thread_id.posts' =>
   [
    'name' => 'api.v1.post.threads.thread_id.posts',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'POST',
    ],
    'path' => '/api/v1/threads/{threadId}/posts',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\PostApiController',
      1 => 'store',
    ],
    'authenticated' => true,
    'permission' => null,
    'responses' =>
     [
      'success' =>
       [
        0 => 201,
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
  'api.v1.put.posts.id' =>
   [
    'name' => 'api.v1.put.posts.id',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'PUT',
    ],
    'path' => '/api/v1/posts/{id}',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\PostApiController',
      1 => 'update',
    ],
    'authenticated' => true,
    'permission' => null,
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
  'api.v1.delete.posts.id' =>
   [
    'name' => 'api.v1.delete.posts.id',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'DELETE',
    ],
    'path' => '/api/v1/posts/{id}',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\PostApiController',
      1 => 'delete',
    ],
    'authenticated' => true,
    'permission' => null,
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
  'api.v1.get.posts.id.revisions' =>
   [
    'name' => 'api.v1.get.posts.id.revisions',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'GET',
    ],
    'path' => '/api/v1/posts/{id}/revisions',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\PostApiController',
      1 => 'revisions',
    ],
    'authenticated' => true,
    'permission' => null,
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
  'api.v1.get.posts.id.revisions.rev_id' =>
   [
    'name' => 'api.v1.get.posts.id.revisions.rev_id',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'GET',
    ],
    'path' => '/api/v1/posts/{id}/revisions/{revId}',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\PostApiController',
      1 => 'revisionDetail',
    ],
    'authenticated' => true,
    'permission' => null,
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
