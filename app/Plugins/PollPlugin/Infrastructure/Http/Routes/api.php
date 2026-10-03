<?php

declare(strict_types=1);

return array (
  'api.v1.get.polls.id' =>
  array (
    'name' => 'api.v1.get.polls.id',
    'scope' => 'api',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'path' => '/api/v1/polls/{id}',
    'callback' =>
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\PollApiController',
      1 => 'show',
    ),
    'authenticated' => false,
    'permission' => NULL,
    'plugin' => 'poll',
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
  'api.v1.post.polls.id.vote' =>
  array (
    'name' => 'api.v1.post.polls.id.vote',
    'scope' => 'api',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'path' => '/api/v1/polls/{id}/vote',
    'callback' =>
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\PollApiController',
      1 => 'vote',
    ),
    'authenticated' => true,
    'permission' => NULL,
    'plugin' => 'poll',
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
      ),
    ),
  ),
  'api.v1.get.polls.id.results' =>
  array (
    'name' => 'api.v1.get.polls.id.results',
    'scope' => 'api',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'path' => '/api/v1/polls/{id}/results',
    'callback' =>
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\PollApiController',
      1 => 'results',
    ),
    'authenticated' => false,
    'permission' => NULL,
    'plugin' => 'poll',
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
  'api.v1.get.threads.id.poll' =>
  array (
    'name' => 'api.v1.get.threads.id.poll',
    'scope' => 'api',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'path' => '/api/v1/threads/{threadId}/poll',
    'callback' =>
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\PollApiController',
      1 => 'showForThread',
    ),
    'authenticated' => false,
    'permission' => NULL,
    'plugin' => 'poll',
    'responses' =>
    array (
      'success' =>
      array (
        0 => 200,
      ),
      'errors' =>
      array (
        0 => 404,
      ),
    ),
  ),
  'api.v1.post.threads.id.poll' =>
  array (
    'name' => 'api.v1.post.threads.id.poll',
    'scope' => 'api',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'path' => '/api/v1/threads/{threadId}/poll',
    'callback' =>
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\PollApiController',
      1 => 'createForThread',
    ),
    'authenticated' => true,
    'permission' => NULL,
    'plugin' => 'poll',
    'responses' =>
    array (
      'success' =>
      array (
        0 => 201,
      ),
      'errors' =>
      array (
        0 => 400,
        1 => 401,
        2 => 403,
        3 => 404,
        4 => 409,
        5 => 422,
      ),
    ),
  ),
  'api.v1.patch.threads.id.poll' =>
  array (
    'name' => 'api.v1.patch.threads.id.poll',
    'scope' => 'api',
    'methods' =>
    array (
      0 => 'PATCH',
    ),
    'path' => '/api/v1/threads/{threadId}/poll',
    'callback' =>
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\PollApiController',
      1 => 'updateForThread',
    ),
    'authenticated' => true,
    'permission' => NULL,
    'plugin' => 'poll',
    'responses' =>
    array (
      'success' =>
      array (
        0 => 200,
      ),
      'errors' =>
      array (
        0 => 400,
        1 => 401,
        2 => 403,
        3 => 404,
        4 => 409,
        5 => 422,
      ),
    ),
  ),
  'api.v1.post.threads.id.poll.close' =>
  array (
    'name' => 'api.v1.post.threads.id.poll.close',
    'scope' => 'api',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'path' => '/api/v1/threads/{threadId}/poll/close',
    'callback' =>
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\PollApiController',
      1 => 'closeForThread',
    ),
    'authenticated' => true,
    'permission' => NULL,
    'plugin' => 'poll',
    'responses' =>
    array (
      'success' =>
      array (
        0 => 200,
      ),
      'errors' =>
      array (
        0 => 400,
        1 => 401,
        2 => 403,
        3 => 404,
      ),
    ),
  ),
  'api.v1.post.threads.id.poll.reopen' =>
  array (
    'name' => 'api.v1.post.threads.id.poll.reopen',
    'scope' => 'api',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'path' => '/api/v1/threads/{threadId}/poll/reopen',
    'callback' =>
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\PollApiController',
      1 => 'reopenForThread',
    ),
    'authenticated' => true,
    'permission' => NULL,
    'plugin' => 'poll',
    'responses' =>
    array (
      'success' =>
      array (
        0 => 200,
      ),
      'errors' =>
      array (
        0 => 400,
        1 => 401,
        2 => 403,
        3 => 404,
        4 => 422,
      ),
    ),
  ),
  'api.v1.delete.threads.id.poll' =>
  array (
    'name' => 'api.v1.delete.threads.id.poll',
    'scope' => 'api',
    'methods' =>
    array (
      0 => 'DELETE',
    ),
    'path' => '/api/v1/threads/{threadId}/poll',
    'callback' =>
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\PollApiController',
      1 => 'deleteForThread',
    ),
    'authenticated' => true,
    'permission' => NULL,
    'plugin' => 'poll',
    'responses' =>
    array (
      'success' =>
      array (
        0 => 200,
      ),
      'errors' =>
      array (
        0 => 400,
        1 => 401,
        2 => 403,
        3 => 404,
        4 => 409,
      ),
    ),
  ),
);
