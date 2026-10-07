<?php

declare(strict_types=1);

return  [
  'api.v1.post.uploads' =>
   [
    'name' => 'api.v1.post.uploads',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'POST',
    ],
    'path' => '/api/v1/uploads',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\RichEditorApiController',
      1 => 'upload',
    ],
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\ApiAuthMiddleware',
    ],
    'authenticated' => false,
    'permission' => null,
    'plugin' => 'rich_editor',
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
  'api.v1.get.users.mention_search' =>
   [
    'name' => 'api.v1.get.users.mention_search',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'GET',
    ],
    'path' => '/api/v1/users/mention-search',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\RichEditorApiController',
      1 => 'mentionSearch',
    ],
    'authenticated' => false,
    'permission' => null,
    'plugin' => 'rich_editor',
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
  'api.v1.post.markdown.preview' =>
   [
    'name' => 'api.v1.post.markdown.preview',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'POST',
    ],
    'path' => '/api/v1/markdown/preview',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\RichEditorApiController',
      1 => 'preview',
    ],
    'authenticated' => false,
    'permission' => null,
    'plugin' => 'rich_editor',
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
  'api.v1.get.emojis' =>
   [
    'name' => 'api.v1.get.emojis',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'GET',
    ],
    'path' => '/api/v1/emojis',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\RichEditorApiController',
      1 => 'emojis',
    ],
    'authenticated' => false,
    'permission' => null,
    'plugin' => 'rich_editor',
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
];
