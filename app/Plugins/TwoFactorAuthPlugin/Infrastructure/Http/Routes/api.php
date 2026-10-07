<?php

declare(strict_types=1);

return  [
  'api.v1.post.auth.2fa.verify' =>
   [
    'name' => 'api.v1.post.auth.2fa.verify',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'POST',
    ],
    'path' => '/api/v1/auth/2fa/verify',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\AuthApiController',
      1 => 'verify2Fa',
    ],
    'authenticated' => true,
    'permission' => null,
    'plugin' => 'two-factor-auth',
    'responses' =>
     [
      'success' =>
       [
        0 => 200,
      ],
      'errors' =>
       [
        0 => 400,
        1 => 404,
        2 => 422,
        3 => 401,
      ],
    ],
  ],
];
