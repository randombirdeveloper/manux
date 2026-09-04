<?php

declare(strict_types=1);

return array (
  'api.v1.post.auth.register' => 
  array (
    'name' => 'api.v1.post.auth.register',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'POST',
    ),
    'path' => '/api/v1/auth/register',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\AuthApiController',
      1 => 'register',
    ),
    'authenticated' => false,
    'permission' => NULL,
    'responses' => 
    array (
      'success' => 
      array (
        0 => 201,
      ),
      'errors' => 
      array (
        0 => 400,
        1 => 404,
        2 => 422,
      ),
    ),
  ),
  'api.v1.post.auth.login' => 
  array (
    'name' => 'api.v1.post.auth.login',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'POST',
    ),
    'path' => '/api/v1/auth/login',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\AuthApiController',
      1 => 'login',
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
  'api.v1.post.auth.forgot.password' => 
  array (
    'name' => 'api.v1.post.auth.forgot.password',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'POST',
    ),
    'path' => '/api/v1/auth/forgot-password',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\AuthApiController',
      1 => 'forgotPassword',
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
  'api.v1.post.auth.reset.password' => 
  array (
    'name' => 'api.v1.post.auth.reset.password',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'POST',
    ),
    'path' => '/api/v1/auth/reset-password',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\AuthApiController',
      1 => 'resetPassword',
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
  'api.v1.get.auth.me' => 
  array (
    'name' => 'api.v1.get.auth.me',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'GET',
    ),
    'path' => '/api/v1/auth/me',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\AuthApiController',
      1 => 'me',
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
  'api.v1.post.auth.revoke.token' => 
  array (
    'name' => 'api.v1.post.auth.revoke.token',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'POST',
    ),
    'path' => '/api/v1/auth/revoke-token',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\AuthApiController',
      1 => 'revokeToken',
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
  'api.v1.post.auth.logout' => 
  array (
    'name' => 'api.v1.post.auth.logout',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'POST',
    ),
    'path' => '/api/v1/auth/logout',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\AuthApiController',
      1 => 'logout',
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
        1 => 401,
      ),
    ),
  ),
);
