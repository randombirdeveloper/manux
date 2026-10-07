<?php

declare(strict_types=1);

return  [
  'api.v1.post.threads.id.typing' =>
   [
    'name' => 'api.v1.post.threads.id.typing',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'POST',
    ],
    'path' => '/api/v1/threads/{id}/typing',
    'callback' =>
     [
      0 => 'App\\Plugins\\LiveInteractionsPlugin\\Controllers\\LiveInteractionsController',
      1 => 'typing',
    ],
    'authenticated' => true,
    'permission' => null,
    'plugin' => 'live_interactions',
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
  'api.v1.post.threads.id.presence' =>
   [
    'name' => 'api.v1.post.threads.id.presence',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'POST',
    ],
    'path' => '/api/v1/threads/{id}/presence',
    'callback' =>
     [
      0 => 'App\\Plugins\\LiveInteractionsPlugin\\Controllers\\LiveInteractionsController',
      1 => 'presence',
    ],
    'authenticated' => true,
    'permission' => null,
    'plugin' => 'live_interactions',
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
  'api.v1.delete.threads.id.presence' =>
   [
    'name' => 'api.v1.delete.threads.id.presence',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'DELETE',
    ],
    'path' => '/api/v1/threads/{id}/presence',
    'callback' =>
     [
      0 => 'App\\Plugins\\LiveInteractionsPlugin\\Controllers\\LiveInteractionsController',
      1 => 'leave',
    ],
    'authenticated' => true,
    'permission' => null,
    'plugin' => 'live_interactions',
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
  'api.v1.post.threads.id.live_vote' =>
   [
    'name' => 'api.v1.post.threads.id.live_vote',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'POST',
    ],
    'path' => '/api/v1/threads/{id}/live-vote',
    'callback' =>
     [
      0 => 'App\\Plugins\\LiveInteractionsPlugin\\Controllers\\LiveInteractionsController',
      1 => 'vote',
    ],
    'authenticated' => true,
    'permission' => null,
    'plugin' => 'live_interactions',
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
