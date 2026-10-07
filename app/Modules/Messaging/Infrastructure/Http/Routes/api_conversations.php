<?php

declare(strict_types=1);

return  [
  'api.v1.get.conversations' =>
   [
    'name' => 'api.v1.get.conversations',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'GET',
    ],
    'path' => '/api/v1/conversations',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\ConversationApiController',
      1 => 'index',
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
  'api.v1.get.conversations.unread_count' =>
   [
    'name' => 'api.v1.get.conversations.unread_count',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'GET',
    ],
    'path' => '/api/v1/conversations/unread-count',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\ConversationApiController',
      1 => 'unreadCount',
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
  'api.v1.post.conversations' =>
   [
    'name' => 'api.v1.post.conversations',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'POST',
    ],
    'path' => '/api/v1/conversations',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\ConversationApiController',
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
  'api.v1.post.conversations.mark_all_read' =>
   [
    'name' => 'api.v1.post.conversations.mark_all_read',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'POST',
    ],
    'path' => '/api/v1/conversations/mark-all-read',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\ConversationApiController',
      1 => 'markAllAsRead',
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
  'api.v1.get.conversations.id.messages' =>
   [
    'name' => 'api.v1.get.conversations.id.messages',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'GET',
    ],
    'path' => '/api/v1/conversations/{id}/messages',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\ConversationApiController',
      1 => 'messages',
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
  'api.v1.post.conversations.id.messages' =>
   [
    'name' => 'api.v1.post.conversations.id.messages',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'POST',
    ],
    'path' => '/api/v1/conversations/{id}/messages',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\ConversationApiController',
      1 => 'sendMessage',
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
];
