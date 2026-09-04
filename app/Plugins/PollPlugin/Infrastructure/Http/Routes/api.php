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
);
