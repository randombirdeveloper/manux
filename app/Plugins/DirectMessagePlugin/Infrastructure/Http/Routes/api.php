<?php

declare(strict_types=1);

return array (
  'api.v1.get.dm.conversations' => 
  array (
    'name' => 'api.v1.get.dm.conversations',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'GET',
    ),
    'path' => '/api/v1/dm/conversations',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\DmChatApiController',
      1 => 'conversations',
    ),
    'authenticated' => false,
    'permission' => NULL,
    'plugin' => 'direct_message',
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
  'api.v1.get.dm.messages.id' => 
  array (
    'name' => 'api.v1.get.dm.messages.id',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'GET',
    ),
    'path' => '/api/v1/dm/messages/{id}',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\DmChatApiController',
      1 => 'messages',
    ),
    'authenticated' => false,
    'permission' => NULL,
    'plugin' => 'direct_message',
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
  'api.v1.post.dm.send' => 
  array (
    'name' => 'api.v1.post.dm.send',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'POST',
    ),
    'path' => '/api/v1/dm/send',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\DmChatApiController',
      1 => 'send',
    ),
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\ApiAuthMiddleware',
    ),
    'authenticated' => false,
    'permission' => NULL,
    'plugin' => 'direct_message',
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
  'api.v1.post.dm.read.id' => 
  array (
    'name' => 'api.v1.post.dm.read.id',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'POST',
    ),
    'path' => '/api/v1/dm/read/{id}',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\DmChatApiController',
      1 => 'read',
    ),
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\ApiAuthMiddleware',
    ),
    'authenticated' => false,
    'permission' => NULL,
    'plugin' => 'direct_message',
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
  'api.v1.post.dm.delete.id' => 
  array (
    'name' => 'api.v1.post.dm.delete.id',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'POST',
    ),
    'path' => '/api/v1/dm/delete/{id}',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\DmChatApiController',
      1 => 'delete',
    ),
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\ApiAuthMiddleware',
    ),
    'authenticated' => false,
    'permission' => NULL,
    'plugin' => 'direct_message',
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
  'api.v1.post.dm.typing.id' => 
  array (
    'name' => 'api.v1.post.dm.typing.id',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'POST',
    ),
    'path' => '/api/v1/dm/typing/{id}',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\DmChatApiController',
      1 => 'typing',
    ),
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\ApiAuthMiddleware',
    ),
    'authenticated' => false,
    'permission' => NULL,
    'plugin' => 'direct_message',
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
      ),
    ),
  ),
  'api.v1.post.dm.seen.id' => 
  array (
    'name' => 'api.v1.post.dm.seen.id',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'POST',
    ),
    'path' => '/api/v1/dm/seen/{id}',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\DmChatApiController',
      1 => 'seen',
    ),
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\ApiAuthMiddleware',
    ),
    'authenticated' => false,
    'permission' => NULL,
    'plugin' => 'direct_message',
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
      ),
    ),
  ),
  'api.v1.get.dm.status.id' => 
  array (
    'name' => 'api.v1.get.dm.status.id',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'GET',
    ),
    'path' => '/api/v1/dm/status/{id}',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\DmChatApiController',
      1 => 'status',
    ),
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\ApiAuthMiddleware',
    ),
    'authenticated' => false,
    'permission' => NULL,
    'plugin' => 'direct_message',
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
      ),
    ),
  ),
);
