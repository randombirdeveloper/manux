<?php

declare(strict_types=1);

return array (
  'api.v1.get.builder.components' => 
  array (
    'name' => 'api.v1.get.builder.components',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'GET',
    ),
    'path' => '/api/v1/builder/components',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\PageBuilderApiController',
      1 => 'components',
    ),
    'authenticated' => true,
    'permission' => 'theme.pagebuilder.use',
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
  'api.v1.get.builder.layouts' => 
  array (
    'name' => 'api.v1.get.builder.layouts',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'GET',
    ),
    'path' => '/api/v1/builder/layouts',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\PageBuilderApiController',
      1 => 'layouts',
    ),
    'authenticated' => true,
    'permission' => 'theme.pagebuilder.use',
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
  'api.v1.get.builder.layouts.slug' => 
  array (
    'name' => 'api.v1.get.builder.layouts.slug',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'GET',
    ),
    'path' => '/api/v1/builder/layouts/{slug}',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\PageBuilderApiController',
      1 => 'showLayout',
    ),
    'authenticated' => true,
    'permission' => 'theme.pagebuilder.use',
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
  'api.v1.post.builder.layouts' => 
  array (
    'name' => 'api.v1.post.builder.layouts',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'POST',
    ),
    'path' => '/api/v1/builder/layouts',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\PageBuilderApiController',
      1 => 'saveLayout',
    ),
    'authenticated' => true,
    'permission' => 'theme.pagebuilder.publish',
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
  'api.v1.delete.builder.layouts.slug' => 
  array (
    'name' => 'api.v1.delete.builder.layouts.slug',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'DELETE',
    ),
    'path' => '/api/v1/builder/layouts/{slug}',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\PageBuilderApiController',
      1 => 'deleteLayout',
    ),
    'authenticated' => true,
    'permission' => 'theme.pagebuilder.publish',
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
  'api.v1.post.builder.preview' => 
  array (
    'name' => 'api.v1.post.builder.preview',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'POST',
    ),
    'path' => '/api/v1/builder/preview',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\PageBuilderApiController',
      1 => 'preview',
    ),
    'authenticated' => true,
    'permission' => 'theme.pagebuilder.use',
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
);
