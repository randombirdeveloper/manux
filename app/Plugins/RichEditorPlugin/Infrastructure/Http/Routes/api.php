<?php

declare(strict_types=1);

return array (
  'api.v1.post.uploads' => 
  array (
    'name' => 'api.v1.post.uploads',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'POST',
    ),
    'path' => '/api/v1/uploads',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\RichEditorApiController',
      1 => 'upload',
    ),
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\ApiAuthMiddleware',
    ),
    'authenticated' => false,
    'permission' => NULL,
    'plugin' => 'rich_editor',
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
  'api.v1.get.users.mention_search' => 
  array (
    'name' => 'api.v1.get.users.mention_search',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'GET',
    ),
    'path' => '/api/v1/users/mention-search',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\RichEditorApiController',
      1 => 'mentionSearch',
    ),
    'authenticated' => false,
    'permission' => NULL,
    'plugin' => 'rich_editor',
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
  'api.v1.post.markdown.preview' => 
  array (
    'name' => 'api.v1.post.markdown.preview',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'POST',
    ),
    'path' => '/api/v1/markdown/preview',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\RichEditorApiController',
      1 => 'preview',
    ),
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\ApiAuthMiddleware',
    ),
    'authenticated' => false,
    'permission' => NULL,
    'plugin' => 'rich_editor',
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
  'api.v1.get.emojis' => 
  array (
    'name' => 'api.v1.get.emojis',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'GET',
    ),
    'path' => '/api/v1/emojis',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\RichEditorApiController',
      1 => 'emojis',
    ),
    'authenticated' => false,
    'permission' => NULL,
    'plugin' => 'rich_editor',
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
