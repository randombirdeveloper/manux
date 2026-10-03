<?php

declare(strict_types=1);

return array (
  'api.v1.get.social.relationship' =>
  array (
    'name' => 'api.v1.get.social.relationship',
    'scope' => 'api',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'path' => '/api/v1/social/relationship/{id}',
    'callback' =>
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\SocialApiController',
      1 => 'relationship',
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
      ),
    ),
  ),
  'api.v1.post.social.follow' =>
  array (
    'name' => 'api.v1.post.social.follow',
    'scope' => 'api',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'path' => '/api/v1/social/follow/{id}',
    'callback' =>
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\SocialApiController',
      1 => 'follow',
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
      ),
    ),
  ),
  'api.v1.post.social.unfollow' =>
  array (
    'name' => 'api.v1.post.social.unfollow',
    'scope' => 'api',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'path' => '/api/v1/social/unfollow/{id}',
    'callback' =>
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\SocialApiController',
      1 => 'unfollow',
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
  'api.v1.get.social.followers' =>
  array (
    'name' => 'api.v1.get.social.followers',
    'scope' => 'api',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'path' => '/api/v1/social/followers/{id}',
    'callback' =>
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\SocialApiController',
      1 => 'followers',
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
  'api.v1.get.social.following' =>
  array (
    'name' => 'api.v1.get.social.following',
    'scope' => 'api',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'path' => '/api/v1/social/following/{id}',
    'callback' =>
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\SocialApiController',
      1 => 'following',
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
  'api.v1.post.social.friend_request' =>
  array (
    'name' => 'api.v1.post.social.friend_request',
    'scope' => 'api',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'path' => '/api/v1/social/friend-request/{id}',
    'callback' =>
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\SocialApiController',
      1 => 'sendFriendRequest',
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
      ),
    ),
  ),
  'api.v1.post.social.friend_accept' =>
  array (
    'name' => 'api.v1.post.social.friend_accept',
    'scope' => 'api',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'path' => '/api/v1/social/friend-accept/{id}',
    'callback' =>
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\SocialApiController',
      1 => 'acceptFriendRequest',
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
      ),
    ),
  ),
  'api.v1.post.social.friend_reject' =>
  array (
    'name' => 'api.v1.post.social.friend_reject',
    'scope' => 'api',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'path' => '/api/v1/social/friend-reject/{id}',
    'callback' =>
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\SocialApiController',
      1 => 'rejectFriendRequest',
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
      ),
    ),
  ),
);
