<?php

declare(strict_types=1);

return  [
  'api.v1.post.auth.register' =>
   [
    'name' => 'api.v1.post.auth.register',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'POST',
    ],
    'path' => '/api/v1/auth/register',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\AuthApiController',
      1 => 'register',
    ],
    'authenticated' => false,
    'permission' => null,
    'responses' =>
     [
      'success' =>
       [
        0 => 201,
      ],
      'errors' =>
       [
        0 => 400,
        1 => 404,
        2 => 422,
      ],
    ],
  ],
  'api.v1.post.auth.login' =>
   [
    'name' => 'api.v1.post.auth.login',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'POST',
    ],
    'path' => '/api/v1/auth/login',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\AuthApiController',
      1 => 'login',
    ],
    'authenticated' => false,
    'permission' => null,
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
      ],
    ],
  ],
  'api.v1.post.auth.forgot.password' =>
   [
    'name' => 'api.v1.post.auth.forgot.password',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'POST',
    ],
    'path' => '/api/v1/auth/forgot-password',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\AuthApiController',
      1 => 'forgotPassword',
    ],
    'authenticated' => false,
    'permission' => null,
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
      ],
    ],
  ],
  'api.v1.post.auth.reset.password' =>
   [
    'name' => 'api.v1.post.auth.reset.password',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'POST',
    ],
    'path' => '/api/v1/auth/reset-password',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\AuthApiController',
      1 => 'resetPassword',
    ],
    'authenticated' => false,
    'permission' => null,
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
      ],
    ],
  ],
  'api.v1.get.auth.me' =>
   [
    'name' => 'api.v1.get.auth.me',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'GET',
    ],
    'path' => '/api/v1/auth/me',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\AuthApiController',
      1 => 'me',
    ],
    'authenticated' => true,
    'permission' => null,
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
  'api.v1.post.auth.revoke.token' =>
   [
    'name' => 'api.v1.post.auth.revoke.token',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'POST',
    ],
    'path' => '/api/v1/auth/revoke-token',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\AuthApiController',
      1 => 'revokeToken',
    ],
    'authenticated' => true,
    'permission' => null,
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
  'api.v1.post.auth.logout' =>
   [
    'name' => 'api.v1.post.auth.logout',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'POST',
    ],
    'path' => '/api/v1/auth/logout',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\AuthApiController',
      1 => 'logout',
    ],
    'authenticated' => true,
    'permission' => null,
    'responses' =>
     [
      'success' =>
       [
        0 => 200,
      ],
      'errors' =>
       [
        0 => 400,
        1 => 401,
      ],
    ],
  ],
  'api.v1.post.auth.guest_nickname' =>
   [
    'name' => 'api.v1.post.auth.guest_nickname',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'POST',
    ],
    'path' => '/api/v1/auth/guest-nickname',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\AuthApiController',
      1 => 'storeGuestNickname',
    ],
    'authenticated' => false,
    'permission' => null,
    'responses' =>
     [
      'success' =>
       [
        0 => 200,
      ],
      'errors' =>
       [
        0 => 400,
        1 => 422,
      ],
    ],
  ],
  'api.v1.csrf_token' =>
   [
    'name' => 'api.v1.csrf_token',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'GET',
    ],
    'path' => '/api/v1/csrf-token',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\CsrfTokenController',
      1 => 'getToken',
    ],
    'authenticated' => false,
    'permission' => null,
    'responses' =>
     [
      'success' =>
       [
        0 => 200,
      ],
      'errors' =>
       [
        0 => 400,
      ],
    ],
  ],
];
