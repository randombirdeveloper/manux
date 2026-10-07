<?php

declare(strict_types=1);

return  [
  'api.v1.post.social.friend_remove' =>
   [
    'name' => 'api.v1.post.social.friend_remove',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'POST',
    ],
    'path' => '/api/v1/social/friend-remove/{id}',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\SocialApiController',
      1 => 'removeFriend',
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
  'api.v1.get.social.friends' =>
   [
    'name' => 'api.v1.get.social.friends',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'GET',
    ],
    'path' => '/api/v1/social/friends/{id}',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\SocialApiController',
      1 => 'friends',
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
  'api.v1.get.social.pending_requests' =>
   [
    'name' => 'api.v1.get.social.pending_requests',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'GET',
    ],
    'path' => '/api/v1/social/pending-requests',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\SocialApiController',
      1 => 'pendingRequests',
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
  'api.v1.get.social.privacy' =>
   [
    'name' => 'api.v1.get.social.privacy',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'GET',
    ],
    'path' => '/api/v1/social/privacy',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\SocialApiController',
      1 => 'getPrivacy',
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
  'api.v1.post.social.privacy' =>
   [
    'name' => 'api.v1.post.social.privacy',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'POST',
    ],
    'path' => '/api/v1/social/privacy',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\SocialApiController',
      1 => 'updatePrivacy',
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
  'api.v1.post.social.birthday' =>
   [
    'name' => 'api.v1.post.social.birthday',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'POST',
    ],
    'path' => '/api/v1/social/birthday',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\SocialApiController',
      1 => 'updateBirthday',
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
  'api.v1.get.social.visitors' =>
   [
    'name' => 'api.v1.get.social.visitors',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'GET',
    ],
    'path' => '/api/v1/social/visitors/{id}',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\SocialApiController',
      1 => 'visitors',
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
