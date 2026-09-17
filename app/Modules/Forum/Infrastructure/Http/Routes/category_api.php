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
);
