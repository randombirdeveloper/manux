<?php

declare(strict_types=1);

return array (
  'api.v1.put.social.cover' => 
  array (
    'name' => 'api.v1.put.social.cover',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'PUT',
      1 => 'POST',
    ),
    'path' => '/api/v1/social/cover',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\SocialApiController',
      1 => 'updateCover',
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
  'api.v1.post.social.avatar.upload' => 
  array (
    'name' => 'api.v1.post.social.avatar.upload',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'POST',
    ),
    'path' => '/api/v1/social/avatar/upload',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\SocialApiController',
      1 => 'uploadAvatar',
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
        2 => 422,
      ),
    ),
  ),
  'api.v1.post.social.cover.upload' => 
  array (
    'name' => 'api.v1.post.social.cover.upload',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'POST',
    ),
    'path' => '/api/v1/social/cover/upload',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\SocialApiController',
      1 => 'uploadCoverImage',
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
        2 => 422,
      ),
    ),
  ),
  'api.v1.patch.user.profile' => 
  array (
    'name' => 'api.v1.patch.user.profile',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'PATCH',
    ),
    'path' => '/api/v1/user/profile',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\UserProfileApiController',
      1 => 'patchProfile',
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
        3 => 409,
        4 => 422,
      ),
    ),
  ),
  'api.v1.put.user.password' => 
  array (
    'name' => 'api.v1.put.user.password',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'PUT',
    ),
    'path' => '/api/v1/user/password',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\UserProfileApiController',
      1 => 'updatePassword',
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
  'api.v1.post.social.avatar.preset' => 
  array (
    'name' => 'api.v1.post.social.avatar.preset',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'POST',
    ),
    'path' => '/api/v1/social/avatar/preset',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\SocialApiController',
      1 => 'selectPresetAvatar',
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
        2 => 422,
      ),
    ),
  ),
  'api.v1.post.social.cover.preset' => 
  array (
    'name' => 'api.v1.post.social.cover.preset',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'POST',
    ),
    'path' => '/api/v1/social/cover/preset',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\SocialApiController',
      1 => 'selectPresetCover',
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
        2 => 422,
      ),
    ),
  ),
  'api.v1.get.social.media.presets' => 
  array (
    'name' => 'api.v1.get.social.media.presets',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'GET',
    ),
    'path' => '/api/v1/social/media/presets',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\SocialApiController',
      1 => 'presets',
    ),
    'authenticated' => false,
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
);
