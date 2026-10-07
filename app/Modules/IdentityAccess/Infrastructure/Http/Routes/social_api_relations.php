<?php

declare(strict_types=1);

return  [
  'api.v1.get.social.relationship' =>
   [
    'name' => 'api.v1.get.social.relationship',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'GET',
    ],
    'path' => '/api/v1/social/relationship/{id}',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\SocialApiController',
      1 => 'relationship',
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
  'api.v1.post.social.follow' =>
   [
    'name' => 'api.v1.post.social.follow',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'POST',
    ],
    'path' => '/api/v1/social/follow/{id}',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\SocialApiController',
      1 => 'follow',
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
  'api.v1.post.social.unfollow' =>
   [
    'name' => 'api.v1.post.social.unfollow',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'POST',
    ],
    'path' => '/api/v1/social/unfollow/{id}',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\SocialApiController',
      1 => 'unfollow',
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
  'api.v1.get.social.followers' =>
   [
    'name' => 'api.v1.get.social.followers',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'GET',
    ],
    'path' => '/api/v1/social/followers/{id}',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\SocialApiController',
      1 => 'followers',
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
  'api.v1.get.social.following' =>
   [
    'name' => 'api.v1.get.social.following',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'GET',
    ],
    'path' => '/api/v1/social/following/{id}',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\SocialApiController',
      1 => 'following',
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
  'api.v1.post.social.friend_request' =>
   [
    'name' => 'api.v1.post.social.friend_request',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'POST',
    ],
    'path' => '/api/v1/social/friend-request/{id}',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\SocialApiController',
      1 => 'sendFriendRequest',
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
  'api.v1.post.social.friend_accept' =>
   [
    'name' => 'api.v1.post.social.friend_accept',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'POST',
    ],
    'path' => '/api/v1/social/friend-accept/{id}',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\SocialApiController',
      1 => 'acceptFriendRequest',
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
  'api.v1.post.social.friend_reject' =>
   [
    'name' => 'api.v1.post.social.friend_reject',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'POST',
    ],
    'path' => '/api/v1/social/friend-reject/{id}',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\SocialApiController',
      1 => 'rejectFriendRequest',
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
