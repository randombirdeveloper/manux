<?php

declare(strict_types=1);

return  [
  'api.v1.post.user.email_change.request' =>
   [
    'name' => 'api.v1.post.user.email_change.request',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'POST',
    ],
    'path' => '/api/v1/user/email-change/request',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\UserProfileApiController',
      1 => 'requestEmailChange',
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
        2 => 404,
        3 => 422,
      ],
    ],
  ],
  'api.v1.post.user.email_change.resend' =>
   [
    'name' => 'api.v1.post.user.email_change.resend',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'POST',
    ],
    'path' => '/api/v1/user/email-change/resend',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\UserProfileApiController',
      1 => 'resendEmailChange',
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
        2 => 404,
        3 => 429,
      ],
    ],
  ],
  'api.v1.post.user.email_change.cancel' =>
   [
    'name' => 'api.v1.post.user.email_change.cancel',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'POST',
    ],
    'path' => '/api/v1/user/email-change/cancel',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\UserProfileApiController',
      1 => 'cancelEmailChange',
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
  'api.v1.delete.user.avatar' =>
   [
    'name' => 'api.v1.delete.user.avatar',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'DELETE',
    ],
    'path' => '/api/v1/user/avatar',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\UserProfileApiController',
      1 => 'removeAvatar',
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
        2 => 404,
      ],
    ],
  ],
  'api.v1.delete.user.cover' =>
   [
    'name' => 'api.v1.delete.user.cover',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'DELETE',
    ],
    'path' => '/api/v1/user/cover',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\UserProfileApiController',
      1 => 'removeCover',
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
        2 => 404,
      ],
    ],
  ],
];
