<?php

declare(strict_types=1);

return  [
  'api.v1.get.dm.conversations' =>
   [
    'name' => 'api.v1.get.dm.conversations',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'GET',
    ],
    'path' => '/api/v1/dm/conversations',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\DmChatApiController',
      1 => 'conversations',
    ],
    'authenticated' => false,
    'permission' => null,
    'plugin' => 'direct_message',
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
  'api.v1.get.dm.messages.id' =>
   [
    'name' => 'api.v1.get.dm.messages.id',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'GET',
    ],
    'path' => '/api/v1/dm/messages/{id}',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\DmChatApiController',
      1 => 'messages',
    ],
    'authenticated' => false,
    'permission' => null,
    'plugin' => 'direct_message',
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
  'api.v1.post.dm.send' =>
   [
    'name' => 'api.v1.post.dm.send',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'POST',
    ],
    'path' => '/api/v1/dm/send',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\DmChatApiController',
      1 => 'send',
    ],
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\ApiAuthMiddleware',
    ],
    'authenticated' => false,
    'permission' => null,
    'plugin' => 'direct_message',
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
  'api.v1.post.dm.read.id' =>
   [
    'name' => 'api.v1.post.dm.read.id',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'POST',
    ],
    'path' => '/api/v1/dm/read/{id}',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\DmChatApiController',
      1 => 'read',
    ],
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\ApiAuthMiddleware',
    ],
    'authenticated' => false,
    'permission' => null,
    'plugin' => 'direct_message',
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
  'api.v1.post.dm.delete.id' =>
   [
    'name' => 'api.v1.post.dm.delete.id',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'POST',
    ],
    'path' => '/api/v1/dm/delete/{id}',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\DmChatApiController',
      1 => 'delete',
    ],
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\ApiAuthMiddleware',
    ],
    'authenticated' => false,
    'permission' => null,
    'plugin' => 'direct_message',
    'responses' =>
     [
      'success' =>
       [
        0 => 200,
      ],
      'errors' =>
       [
        0 => 400,
        1 => 401,
        2 => 403,
        3 => 404,
      ],
    ],
  ],
  'api.v1.post.dm.typing.id' =>
   [
    'name' => 'api.v1.post.dm.typing.id',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'POST',
    ],
    'path' => '/api/v1/dm/typing/{id}',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\DmChatApiController',
      1 => 'typing',
    ],
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\ApiAuthMiddleware',
    ],
    'authenticated' => false,
    'permission' => null,
    'plugin' => 'direct_message',
    'responses' =>
     [
      'success' =>
       [
        0 => 200,
      ],
      'errors' =>
       [
        0 => 400,
        1 => 401,
      ],
    ],
  ],
  'api.v1.post.dm.seen.id' =>
   [
    'name' => 'api.v1.post.dm.seen.id',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'POST',
    ],
    'path' => '/api/v1/dm/seen/{id}',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\DmChatApiController',
      1 => 'seen',
    ],
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\ApiAuthMiddleware',
    ],
    'authenticated' => false,
    'permission' => null,
    'plugin' => 'direct_message',
    'responses' =>
     [
      'success' =>
       [
        0 => 200,
      ],
      'errors' =>
       [
        0 => 400,
        1 => 401,
      ],
    ],
  ],
  'api.v1.get.dm.status.id' =>
   [
    'name' => 'api.v1.get.dm.status.id',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'GET',
    ],
    'path' => '/api/v1/dm/status/{id}',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\DmChatApiController',
      1 => 'status',
    ],
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\ApiAuthMiddleware',
    ],
    'authenticated' => false,
    'permission' => null,
    'plugin' => 'direct_message',
    'responses' =>
     [
      'success' =>
       [
        0 => 200,
      ],
      'errors' =>
       [
        0 => 400,
        1 => 401,
      ],
    ],
  ],
];
