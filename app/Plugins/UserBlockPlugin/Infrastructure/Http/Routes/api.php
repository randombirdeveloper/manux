<?php

declare(strict_types=1);

return array (
  'api.v1.get.user_blocks' => 
  array (
    'name' => 'api.v1.get.user_blocks',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'GET',
    ),
    'path' => '/api/v1/user-blocks',
    'callback' => 
    array (
      0 => 'App\\Plugins\\UserBlockPlugin\\Controllers\\UserBlockApiController',
      1 => 'list',
    ),
    'authenticated' => false,
    'permission' => NULL,
    'plugin' => 'user_block',
    'responses' => 
    array (
      'success' => 
      array (
        0 => 200,
      ),
      'errors' => 
      array (
        0 => 401,
      ),
    ),
  ),
  'api.v1.post.user_blocks' => 
  array (
    'name' => 'api.v1.post.user_blocks',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'POST',
    ),
    'path' => '/api/v1/user-blocks',
    'callback' => 
    array (
      0 => 'App\\Plugins\\UserBlockPlugin\\Controllers\\UserBlockApiController',
      1 => 'block',
    ),
    'authenticated' => true,
    'permission' => NULL,
    'plugin' => 'user_block',
    'responses' => 
    array (
      'success' => 
      array (
        0 => 200,
      ),
      'errors' => 
      array (
        0 => 401,
        1 => 403,
        2 => 422,
        3 => 429,
      ),
    ),
  ),
  'api.v1.delete.user_blocks.id' => 
  array (
    'name' => 'api.v1.delete.user_blocks.id',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'DELETE',
    ),
    'path' => '/api/v1/user-blocks/{id}',
    'callback' => 
    array (
      0 => 'App\\Plugins\\UserBlockPlugin\\Controllers\\UserBlockApiController',
      1 => 'unblock',
    ),
    'authenticated' => true,
    'permission' => NULL,
    'plugin' => 'user_block',
    'responses' => 
    array (
      'success' => 
      array (
        0 => 200,
      ),
      'errors' => 
      array (
        0 => 401,
        1 => 403,
        2 => 404,
      ),
    ),
  ),
  'api.v1.get.blocks' => 
  array (
    'name' => 'api.v1.get.blocks',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'GET',
    ),
    'path' => '/api/v1/blocks',
    'callback' => 
    array (
      0 => 'App\\Plugins\\UserBlockPlugin\\Controllers\\UserBlockApiController',
      1 => 'list',
    ),
    'authenticated' => false,
    'permission' => NULL,
    'plugin' => 'user_block',
    'responses' => 
    array (
      'success' => 
      array (
        0 => 200,
      ),
      'errors' => 
      array (
        0 => 401,
      ),
    ),
  ),
  'api.v1.post.blocks.block' => 
  array (
    'name' => 'api.v1.post.blocks.block',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'POST',
    ),
    'path' => '/api/v1/blocks/block',
    'callback' => 
    array (
      0 => 'App\\Plugins\\UserBlockPlugin\\Controllers\\UserBlockApiController',
      1 => 'block',
    ),
    'authenticated' => true,
    'permission' => NULL,
    'plugin' => 'user_block',
    'responses' => 
    array (
      'success' => 
      array (
        0 => 200,
      ),
      'errors' => 
      array (
        0 => 401,
        1 => 403,
        2 => 422,
        3 => 429,
      ),
    ),
  ),
  'api.v1.post.blocks.unblock.id' => 
  array (
    'name' => 'api.v1.post.blocks.unblock.id',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'POST',
    ),
    'path' => '/api/v1/blocks/unblock/{id}',
    'callback' => 
    array (
      0 => 'App\\Plugins\\UserBlockPlugin\\Controllers\\UserBlockApiController',
      1 => 'unblock',
    ),
    'authenticated' => true,
    'permission' => NULL,
    'plugin' => 'user_block',
    'responses' => 
    array (
      'success' => 
      array (
        0 => 200,
      ),
      'errors' => 
      array (
        0 => 401,
        1 => 403,
        2 => 404,
      ),
    ),
  ),
);
