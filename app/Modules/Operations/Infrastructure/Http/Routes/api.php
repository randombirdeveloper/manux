<?php

declare(strict_types=1);

return array (
  'api.v1.post.upload' =>
  array (
    'name' => 'api.v1.post.upload',
    'scope' => 'api',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'path' => '/api/v1/upload',
    'callback' =>
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\UploadApiController',
      1 => 'upload',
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
  'api.v2.get.version' =>
  array (
    'name' => 'api.v2.get.version',
    'scope' => 'api',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'path' => '/api/v2/version',
    'callback' =>
    array (
      0 => 'App\\Http\\Controllers\\Api\\V2\\VersionApiController',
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
  'docs.index' =>
  array (
    'name' => 'docs.index',
    'scope' => 'api',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'path' => '/api/docs',
    'callback' =>
    array (
      0 => 'App\\Http\\Controllers\\SwaggerUiController',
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
  'docs.spec' =>
  array (
    'name' => 'docs.spec',
    'scope' => 'api',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'path' => '/api/docs/spec',
    'callback' =>
    array (
      0 => 'App\\Http\\Controllers\\SwaggerUiController',
      1 => 'spec',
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
  'api.v1.health' =>
  array (
    'name' => 'api.v1.health',
    'scope' => 'api',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'path' => '/api/health',
    'callback' =>
    array (
      0 => 'App\\Http\\Controllers\\HealthController',
      1 => 'health',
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
        0 => 503,
      ),
    ),
  ),
  'graphql' =>
  array (
    'name' => 'graphql',
    'scope' => 'api',
    'methods' =>
    array (
      0 => 'POST',
      1 => 'GET',
    ),
    'path' => '/graphql',
    'callback' =>
    array (
      0 => 'Manux\\Extension\\GraphQLApi\\GraphQLController',
      1 => 'handle',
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
        1 => 410,
      ),
    ),
  ),
);
