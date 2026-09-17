<?php

declare(strict_types=1);

return array (
  'api.v1.post.social.friend_remove' => 
  array (
    'name' => 'api.v1.post.social.friend_remove',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'POST',
    ),
    'path' => '/api/v1/social/friend-remove/{id}',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\SocialApiController',
      1 => 'removeFriend',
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
  'api.v1.get.social.friends' => 
  array (
    'name' => 'api.v1.get.social.friends',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'GET',
    ),
    'path' => '/api/v1/social/friends/{id}',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\SocialApiController',
      1 => 'friends',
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
      ),
    ),
  ),
  'api.v1.get.social.pending_requests' => 
  array (
    'name' => 'api.v1.get.social.pending_requests',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'GET',
    ),
    'path' => '/api/v1/social/pending-requests',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\SocialApiController',
      1 => 'pendingRequests',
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
  'api.v1.get.social.privacy' => 
  array (
    'name' => 'api.v1.get.social.privacy',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'GET',
    ),
    'path' => '/api/v1/social/privacy',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\SocialApiController',
      1 => 'getPrivacy',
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
  'api.v1.post.social.privacy' => 
  array (
    'name' => 'api.v1.post.social.privacy',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'POST',
    ),
    'path' => '/api/v1/social/privacy',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\SocialApiController',
      1 => 'updatePrivacy',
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
  'api.v1.post.social.birthday' => 
  array (
    'name' => 'api.v1.post.social.birthday',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'POST',
    ),
    'path' => '/api/v1/social/birthday',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\SocialApiController',
      1 => 'updateBirthday',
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
  'api.v1.get.social.visitors' => 
  array (
    'name' => 'api.v1.get.social.visitors',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'GET',
    ),
    'path' => '/api/v1/social/visitors/{id}',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\SocialApiController',
      1 => 'visitors',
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
      ),
    ),
  ),
);
