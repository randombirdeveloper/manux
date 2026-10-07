<?php

declare(strict_types=1);

return  [
  'api.v1.get.badges' =>
   [
    'name' => 'api.v1.get.badges',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'GET',
    ],
    'path' => '/api/v1/badges',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\BadgeApiController',
      1 => 'index',
    ],
    'authenticated' => false,
    'permission' => null,
    'plugin' => 'badge',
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
  'api.v1.get.users.user_id.badges' =>
   [
    'name' => 'api.v1.get.users.user_id.badges',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'GET',
    ],
    'path' => '/api/v1/users/{userId}/badges',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\BadgeApiController',
      1 => 'userBadges',
    ],
    'authenticated' => false,
    'permission' => null,
    'plugin' => 'badge',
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
  'api.v1.get.users.user_id.badges.progress' =>
   [
    'name' => 'api.v1.get.users.user_id.badges.progress',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'GET',
    ],
    'path' => '/api/v1/users/{userId}/badges/progress',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\BadgeApiController',
      1 => 'userBadgeProgress',
    ],
    'authenticated' => false,
    'permission' => null,
    'plugin' => 'badge',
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
];
