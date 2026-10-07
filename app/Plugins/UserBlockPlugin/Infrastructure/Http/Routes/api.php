<?php

declare(strict_types=1);

return  [
  'api.v1.get.user_blocks' =>
   [
    'name' => 'api.v1.get.user_blocks',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'GET',
    ],
    'path' => '/api/v1/user-blocks',
    'callback' =>
     [
      0 => 'App\\Plugins\\UserBlockPlugin\\Controllers\\UserBlockApiController',
      1 => 'list',
    ],
    'authenticated' => false,
    'permission' => null,
    'plugin' => 'user_block',
    'responses' =>
     [
      'success' =>
       [
        0 => 200,
      ],
      'errors' =>
       [
        0 => 401,
      ],
    ],
  ],
  'api.v1.post.user_blocks' =>
   [
    'name' => 'api.v1.post.user_blocks',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'POST',
    ],
    'path' => '/api/v1/user-blocks',
    'callback' =>
     [
      0 => 'App\\Plugins\\UserBlockPlugin\\Controllers\\UserBlockApiController',
      1 => 'block',
    ],
    'authenticated' => true,
    'permission' => null,
    'plugin' => 'user_block',
    'responses' =>
     [
      'success' =>
       [
        0 => 200,
      ],
      'errors' =>
       [
        0 => 401,
        1 => 403,
        2 => 422,
        3 => 429,
      ],
    ],
  ],
  'api.v1.delete.user_blocks.id' =>
   [
    'name' => 'api.v1.delete.user_blocks.id',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'DELETE',
    ],
    'path' => '/api/v1/user-blocks/{id}',
    'callback' =>
     [
      0 => 'App\\Plugins\\UserBlockPlugin\\Controllers\\UserBlockApiController',
      1 => 'unblock',
    ],
    'authenticated' => true,
    'permission' => null,
    'plugin' => 'user_block',
    'responses' =>
     [
      'success' =>
       [
        0 => 200,
      ],
      'errors' =>
       [
        0 => 401,
        1 => 403,
        2 => 404,
      ],
    ],
  ],
  'api.v1.get.blocks' =>
   [
    'name' => 'api.v1.get.blocks',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'GET',
    ],
    'path' => '/api/v1/blocks',
    'callback' =>
     [
      0 => 'App\\Plugins\\UserBlockPlugin\\Controllers\\UserBlockApiController',
      1 => 'list',
    ],
    'authenticated' => false,
    'permission' => null,
    'plugin' => 'user_block',
    'responses' =>
     [
      'success' =>
       [
        0 => 200,
      ],
      'errors' =>
       [
        0 => 401,
      ],
    ],
  ],
  'api.v1.post.blocks.block' =>
   [
    'name' => 'api.v1.post.blocks.block',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'POST',
    ],
    'path' => '/api/v1/blocks/block',
    'callback' =>
     [
      0 => 'App\\Plugins\\UserBlockPlugin\\Controllers\\UserBlockApiController',
      1 => 'block',
    ],
    'authenticated' => true,
    'permission' => null,
    'plugin' => 'user_block',
    'responses' =>
     [
      'success' =>
       [
        0 => 200,
      ],
      'errors' =>
       [
        0 => 401,
        1 => 403,
        2 => 422,
        3 => 429,
      ],
    ],
  ],
  'api.v1.post.blocks.unblock.id' =>
   [
    'name' => 'api.v1.post.blocks.unblock.id',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'POST',
    ],
    'path' => '/api/v1/blocks/unblock/{id}',
    'callback' =>
     [
      0 => 'App\\Plugins\\UserBlockPlugin\\Controllers\\UserBlockApiController',
      1 => 'unblock',
    ],
    'authenticated' => true,
    'permission' => null,
    'plugin' => 'user_block',
    'responses' =>
     [
      'success' =>
       [
        0 => 200,
      ],
      'errors' =>
       [
        0 => 401,
        1 => 403,
        2 => 404,
      ],
    ],
  ],
];
