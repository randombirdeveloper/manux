<?php

declare(strict_types=1);

return  [
  'api.v1.get.builder.components' =>
   [
    'name' => 'api.v1.get.builder.components',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'GET',
    ],
    'path' => '/api/v1/builder/components',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\PageBuilderApiController',
      1 => 'components',
    ],
    'authenticated' => true,
    'permission' => 'theme.pagebuilder.use',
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
  'api.v1.get.builder.layouts' =>
   [
    'name' => 'api.v1.get.builder.layouts',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'GET',
    ],
    'path' => '/api/v1/builder/layouts',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\PageBuilderApiController',
      1 => 'layouts',
    ],
    'authenticated' => true,
    'permission' => 'theme.pagebuilder.use',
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
  'api.v1.get.builder.layouts.slug' =>
   [
    'name' => 'api.v1.get.builder.layouts.slug',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'GET',
    ],
    'path' => '/api/v1/builder/layouts/{slug}',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\PageBuilderApiController',
      1 => 'showLayout',
    ],
    'authenticated' => true,
    'permission' => 'theme.pagebuilder.use',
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
  'api.v1.post.builder.layouts' =>
   [
    'name' => 'api.v1.post.builder.layouts',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'POST',
    ],
    'path' => '/api/v1/builder/layouts',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\PageBuilderApiController',
      1 => 'saveLayout',
    ],
    'authenticated' => true,
    'permission' => 'theme.pagebuilder.publish',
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
  'api.v1.delete.builder.layouts.slug' =>
   [
    'name' => 'api.v1.delete.builder.layouts.slug',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'DELETE',
    ],
    'path' => '/api/v1/builder/layouts/{slug}',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\PageBuilderApiController',
      1 => 'deleteLayout',
    ],
    'authenticated' => true,
    'permission' => 'theme.pagebuilder.publish',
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
  'api.v1.post.builder.preview' =>
   [
    'name' => 'api.v1.post.builder.preview',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'POST',
    ],
    'path' => '/api/v1/builder/preview',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\PageBuilderApiController',
      1 => 'preview',
    ],
    'authenticated' => true,
    'permission' => 'theme.pagebuilder.use',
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
];
