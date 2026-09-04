<?php

declare(strict_types=1);

return array (
  'api.v1.post.threads.id.typing' => 
  array (
    'name' => 'api.v1.post.threads.id.typing',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'POST',
    ),
    'path' => '/api/v1/threads/{id}/typing',
    'callback' => 
    array (
      0 => 'App\\Plugins\\LiveInteractionsPlugin\\Controllers\\LiveInteractionsController',
      1 => 'typing',
    ),
    'authenticated' => true,
    'permission' => NULL,
    'plugin' => 'live_interactions',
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
  'api.v1.post.threads.id.presence' => 
  array (
    'name' => 'api.v1.post.threads.id.presence',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'POST',
    ),
    'path' => '/api/v1/threads/{id}/presence',
    'callback' => 
    array (
      0 => 'App\\Plugins\\LiveInteractionsPlugin\\Controllers\\LiveInteractionsController',
      1 => 'presence',
    ),
    'authenticated' => true,
    'permission' => NULL,
    'plugin' => 'live_interactions',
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
  'api.v1.delete.threads.id.presence' => 
  array (
    'name' => 'api.v1.delete.threads.id.presence',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'DELETE',
    ),
    'path' => '/api/v1/threads/{id}/presence',
    'callback' => 
    array (
      0 => 'App\\Plugins\\LiveInteractionsPlugin\\Controllers\\LiveInteractionsController',
      1 => 'leave',
    ),
    'authenticated' => true,
    'permission' => NULL,
    'plugin' => 'live_interactions',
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
  'api.v1.post.threads.id.live_vote' => 
  array (
    'name' => 'api.v1.post.threads.id.live_vote',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'POST',
    ),
    'path' => '/api/v1/threads/{id}/live-vote',
    'callback' => 
    array (
      0 => 'App\\Plugins\\LiveInteractionsPlugin\\Controllers\\LiveInteractionsController',
      1 => 'vote',
    ),
    'authenticated' => true,
    'permission' => NULL,
    'plugin' => 'live_interactions',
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
);
