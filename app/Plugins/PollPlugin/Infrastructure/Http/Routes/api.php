<?php

declare(strict_types=1);

return  [
  'api.v1.get.polls.id' =>
   [
    'name' => 'api.v1.get.polls.id',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'GET',
    ],
    'path' => '/api/v1/polls/{id}',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\PollApiController',
      1 => 'show',
    ],
    'authenticated' => false,
    'permission' => null,
    'plugin' => 'poll',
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
  'api.v1.post.polls.id.vote' =>
   [
    'name' => 'api.v1.post.polls.id.vote',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'POST',
    ],
    'path' => '/api/v1/polls/{id}/vote',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\PollApiController',
      1 => 'vote',
    ],
    'authenticated' => true,
    'permission' => null,
    'plugin' => 'poll',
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
  'api.v1.get.polls.id.results' =>
   [
    'name' => 'api.v1.get.polls.id.results',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'GET',
    ],
    'path' => '/api/v1/polls/{id}/results',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\PollApiController',
      1 => 'results',
    ],
    'authenticated' => false,
    'permission' => null,
    'plugin' => 'poll',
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
  'api.v1.get.threads.id.poll' =>
   [
    'name' => 'api.v1.get.threads.id.poll',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'GET',
    ],
    'path' => '/api/v1/threads/{threadId}/poll',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\PollApiController',
      1 => 'showForThread',
    ],
    'authenticated' => false,
    'permission' => null,
    'plugin' => 'poll',
    'responses' =>
     [
      'success' =>
       [
        0 => 200,
      ],
      'errors' =>
       [
        0 => 404,
      ],
    ],
  ],
  'api.v1.post.threads.id.poll' =>
   [
    'name' => 'api.v1.post.threads.id.poll',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'POST',
    ],
    'path' => '/api/v1/threads/{threadId}/poll',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\PollApiController',
      1 => 'createForThread',
    ],
    'authenticated' => true,
    'permission' => null,
    'plugin' => 'poll',
    'responses' =>
     [
      'success' =>
       [
        0 => 201,
      ],
      'errors' =>
       [
        0 => 400,
        1 => 401,
        2 => 403,
        3 => 404,
        4 => 409,
        5 => 422,
      ],
    ],
  ],
  'api.v1.patch.threads.id.poll' =>
   [
    'name' => 'api.v1.patch.threads.id.poll',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'PATCH',
    ],
    'path' => '/api/v1/threads/{threadId}/poll',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\PollApiController',
      1 => 'updateForThread',
    ],
    'authenticated' => true,
    'permission' => null,
    'plugin' => 'poll',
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
        4 => 409,
        5 => 422,
      ],
    ],
  ],
  'api.v1.post.threads.id.poll.close' =>
   [
    'name' => 'api.v1.post.threads.id.poll.close',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'POST',
    ],
    'path' => '/api/v1/threads/{threadId}/poll/close',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\PollApiController',
      1 => 'closeForThread',
    ],
    'authenticated' => true,
    'permission' => null,
    'plugin' => 'poll',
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
  'api.v1.post.threads.id.poll.reopen' =>
   [
    'name' => 'api.v1.post.threads.id.poll.reopen',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'POST',
    ],
    'path' => '/api/v1/threads/{threadId}/poll/reopen',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\PollApiController',
      1 => 'reopenForThread',
    ],
    'authenticated' => true,
    'permission' => null,
    'plugin' => 'poll',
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
        4 => 422,
      ],
    ],
  ],
  'api.v1.delete.threads.id.poll' =>
   [
    'name' => 'api.v1.delete.threads.id.poll',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'DELETE',
    ],
    'path' => '/api/v1/threads/{threadId}/poll',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\PollApiController',
      1 => 'deleteForThread',
    ],
    'authenticated' => true,
    'permission' => null,
    'plugin' => 'poll',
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
        4 => 409,
      ],
    ],
  ],
];
