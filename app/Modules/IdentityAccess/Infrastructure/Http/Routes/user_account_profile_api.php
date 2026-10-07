<?php

declare(strict_types=1);

return  [
  'api.v1.put.social.cover' =>
   [
    'name' => 'api.v1.put.social.cover',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'PUT',
      1 => 'POST',
    ],
    'path' => '/api/v1/social/cover',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\SocialApiController',
      1 => 'updateCover',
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
  'api.v1.post.social.avatar.upload' =>
   [
    'name' => 'api.v1.post.social.avatar.upload',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'POST',
    ],
    'path' => '/api/v1/social/avatar/upload',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\SocialApiController',
      1 => 'uploadAvatar',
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
        2 => 422,
      ],
    ],
  ],
  'api.v1.post.social.cover.upload' =>
   [
    'name' => 'api.v1.post.social.cover.upload',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'POST',
    ],
    'path' => '/api/v1/social/cover/upload',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\SocialApiController',
      1 => 'uploadCoverImage',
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
        2 => 422,
      ],
    ],
  ],
  'api.v1.patch.user.profile' =>
   [
    'name' => 'api.v1.patch.user.profile',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'PATCH',
    ],
    'path' => '/api/v1/user/profile',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\UserProfileApiController',
      1 => 'patchProfile',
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
        3 => 409,
        4 => 422,
      ],
    ],
  ],
  'api.v1.put.user.password' =>
   [
    'name' => 'api.v1.put.user.password',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'PUT',
    ],
    'path' => '/api/v1/user/password',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\UserProfileApiController',
      1 => 'updatePassword',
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
  'api.v1.post.social.avatar.preset' =>
   [
    'name' => 'api.v1.post.social.avatar.preset',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'POST',
    ],
    'path' => '/api/v1/social/avatar/preset',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\SocialApiController',
      1 => 'selectPresetAvatar',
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
        2 => 422,
      ],
    ],
  ],
  'api.v1.post.social.cover.preset' =>
   [
    'name' => 'api.v1.post.social.cover.preset',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'POST',
    ],
    'path' => '/api/v1/social/cover/preset',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\SocialApiController',
      1 => 'selectPresetCover',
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
        2 => 422,
      ],
    ],
  ],
  'api.v1.get.social.media.presets' =>
   [
    'name' => 'api.v1.get.social.media.presets',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'GET',
    ],
    'path' => '/api/v1/social/media/presets',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\SocialApiController',
      1 => 'presets',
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
        1 => 401,
      ],
    ],
  ],
];
