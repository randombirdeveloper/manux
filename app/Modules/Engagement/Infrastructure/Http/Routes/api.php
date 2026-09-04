<?php

declare(strict_types=1);

return array (
  'api.v1.post.threads.thread_id.vote' => 
  array (
    'name' => 'api.v1.post.threads.thread_id.vote',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'POST',
    ),
    'path' => '/api/v1/threads/{threadId}/vote',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\VoteApiController',
      1 => 'voteThread',
    ),
    'authenticated' => true,
    'permission' => NULL,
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
  'api.v1.put.posts.id.reactions.type' => 
  array (
    'name' => 'api.v1.put.posts.id.reactions.type',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'PUT',
    ),
    'path' => '/api/v1/posts/{id}/reactions/{type}',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\PostReactionApiController',
      1 => 'add',
    ),
    'authenticated' => true,
    'permission' => 'post.react',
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
        4 => 403,
      ),
    ),
  ),
  'api.v1.delete.posts.id.reactions.type' => 
  array (
    'name' => 'api.v1.delete.posts.id.reactions.type',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'DELETE',
    ),
    'path' => '/api/v1/posts/{id}/reactions/{type}',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\PostReactionApiController',
      1 => 'remove',
    ),
    'authenticated' => true,
    'permission' => 'post.react',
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
        4 => 403,
      ),
    ),
  ),
  'api.v1.get.posts.id.reactions' => 
  array (
    'name' => 'api.v1.get.posts.id.reactions',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'GET',
    ),
    'path' => '/api/v1/posts/{id}/reactions',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\PostReactionApiController',
      1 => 'summary',
    ),
    'authenticated' => false,
    'permission' => NULL,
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
  'api.v1.post.posts.post_id.vote' => 
  array (
    'name' => 'api.v1.post.posts.post_id.vote',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'POST',
    ),
    'path' => '/api/v1/posts/{postId}/vote',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\VoteApiController',
      1 => 'votePost',
    ),
    'authenticated' => true,
    'permission' => NULL,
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
