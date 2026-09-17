<?php

declare(strict_types=1);

return array (
  'api.v1.post.user.email_change.request' => 
  array (
    'name' => 'api.v1.post.user.email_change.request',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'POST',
    ),
    'path' => '/api/v1/user/email-change/request',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\UserProfileApiController',
      1 => 'requestEmailChange',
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
        2 => 404,
        3 => 422,
      ),
    ),
  ),
  'api.v1.post.user.email_change.resend' => 
  array (
    'name' => 'api.v1.post.user.email_change.resend',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'POST',
    ),
    'path' => '/api/v1/user/email-change/resend',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\UserProfileApiController',
      1 => 'resendEmailChange',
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
        2 => 404,
        3 => 429,
      ),
    ),
  ),
  'api.v1.post.user.email_change.cancel' => 
  array (
    'name' => 'api.v1.post.user.email_change.cancel',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'POST',
    ),
    'path' => '/api/v1/user/email-change/cancel',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\UserProfileApiController',
      1 => 'cancelEmailChange',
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
  'api.v1.delete.user.avatar' => 
  array (
    'name' => 'api.v1.delete.user.avatar',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'DELETE',
    ),
    'path' => '/api/v1/user/avatar',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\UserProfileApiController',
      1 => 'removeAvatar',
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
        2 => 404,
      ),
    ),
  ),
  'api.v1.delete.user.cover' => 
  array (
    'name' => 'api.v1.delete.user.cover',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'DELETE',
    ),
    'path' => '/api/v1/user/cover',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\UserProfileApiController',
      1 => 'removeCover',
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
        2 => 404,
      ),
    ),
  ),
);
