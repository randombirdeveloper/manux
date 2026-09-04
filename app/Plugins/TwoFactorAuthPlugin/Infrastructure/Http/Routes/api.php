<?php

declare(strict_types=1);

return array (
  'api.v1.post.auth.2fa.verify' => 
  array (
    'name' => 'api.v1.post.auth.2fa.verify',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'POST',
    ),
    'path' => '/api/v1/auth/2fa/verify',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\AuthApiController',
      1 => 'verify2Fa',
    ),
    'authenticated' => true,
    'permission' => NULL,
    'plugin' => 'two-factor-auth',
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
