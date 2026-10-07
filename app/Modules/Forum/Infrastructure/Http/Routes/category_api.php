<?php

declare(strict_types=1);

return  [
  'api.v1.get.categories' =>
   [
    'name' => 'api.v1.get.categories',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'GET',
    ],
    'path' => '/api/v1/categories',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\CategoryApiController',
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
  'api.v1.get.categories.id' =>
   [
    'name' => 'api.v1.get.categories.id',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'GET',
    ],
    'path' => '/api/v1/categories/{id}',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\CategoryApiController',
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
  'api.v1.get.tags' =>
   [
    'name' => 'api.v1.get.tags',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'GET',
    ],
    'path' => '/api/v1/tags',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\TagApiController',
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
  'api.v1.post.categories' =>
   [
    'name' => 'api.v1.post.categories',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'POST',
    ],
    'path' => '/api/v1/categories',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\CategoryApiController',
      1 => 'store',
    ],
    'authenticated' => true,
    'permission' => 'category.create',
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
        4 => 403,
      ],
    ],
  ],
  'api.v1.put.categories.id' =>
   [
    'name' => 'api.v1.put.categories.id',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'PUT',
    ],
    'path' => '/api/v1/categories/{id}',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\CategoryApiController',
      1 => 'update',
    ],
    'authenticated' => true,
    'permission' => 'category.edit',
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
        4 => 403,
      ],
    ],
  ],
  'api.v1.delete.categories.id' =>
   [
    'name' => 'api.v1.delete.categories.id',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'DELETE',
    ],
    'path' => '/api/v1/categories/{id}',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\CategoryApiController',
      1 => 'delete',
    ],
    'authenticated' => true,
    'permission' => 'category.delete',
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
        4 => 403,
      ],
    ],
  ],
  'api.v1.post.tags' =>
   [
    'name' => 'api.v1.post.tags',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'POST',
    ],
    'path' => '/api/v1/tags',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\TagApiController',
      1 => 'store',
    ],
    'authenticated' => true,
    'permission' => 'category.create',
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
        4 => 403,
      ],
    ],
  ],
];
