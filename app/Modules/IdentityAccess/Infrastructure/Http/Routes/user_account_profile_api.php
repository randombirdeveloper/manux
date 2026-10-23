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
  'api.v1.get.social.media.presets' => [
    'name' => 'api.v1.get.social.media.presets',
    'scope' => 'api',
    'methods' => ['GET'],
    'path' => '/api/v1/social/media/presets',
    'callback' => ['App\\Http\\Controllers\\Api\\V1\\SocialApiController', 'presets'],
    'authenticated' => false,
    'permission' => null,
    'responses' => ['success' => [200], 'errors' => [400, 401]],
  ],
  'api.v1.get.user.external_lists' => [
    'name' => 'api.v1.get.user.external_lists',
    'scope' => 'api',
    'methods' => ['GET'],
    'path' => (string)universal('endpoints.api.v1.get.user.external_lists'),
    'callback' => ['App\\Http\\Controllers\\Api\\V1\\ExternalMediaAccountApiController', 'userLists'],
    'authenticated' => false,
    'permission' => null,
    'responses' => ['success' => [200], 'errors' => [403, 404, 422]],
  ],
  'api.v1.post.user.external_lists.link' => [
    'name' => 'api.v1.post.user.external_lists.link',
    'scope' => 'api',
    'methods' => ['POST'],
    'path' => endpoint_resolve('api.v1.post.user.external_lists.link'),
    'callback' => ['App\\Http\\Controllers\\Api\\V1\\ExternalMediaAccountApiController', 'link'],
    'authenticated' => true,
    'permission' => null,
    'responses' => ['success' => [200], 'errors' => [400, 401, 422]],
  ],
  'api.v1.post.user.external_lists.sync' => [
    'name' => 'api.v1.post.user.external_lists.sync',
    'scope' => 'api',
    'methods' => ['POST'],
    'path' => endpoint_resolve('api.v1.post.user.external_lists.sync'),
    'callback' => ['App\\Http\\Controllers\\Api\\V1\\ExternalMediaAccountApiController', 'sync'],
    'authenticated' => true,
    'permission' => null,
    'responses' => ['success' => [200], 'errors' => [400, 401, 422]],
  ],
  'api.v1.post.user.external_lists.unlink' => [
    'name' => 'api.v1.post.user.external_lists.unlink',
    'scope' => 'api',
    'methods' => ['POST'],
    'path' => endpoint_resolve('api.v1.post.user.external_lists.unlink'),
    'callback' => ['App\\Http\\Controllers\\Api\\V1\\ExternalMediaAccountApiController', 'unlink'],
    'authenticated' => true,
    'permission' => null,
    'responses' => ['success' => [200], 'errors' => [400, 401, 422]],
  ],
];
