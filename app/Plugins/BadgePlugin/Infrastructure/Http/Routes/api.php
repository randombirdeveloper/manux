<?php

declare(strict_types=1);

return array (
  'api.v1.get.badges' =>
  array (
    'name' => 'api.v1.get.badges',
    'scope' => 'api',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'path' => '/api/v1/badges',
    'callback' =>
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\BadgeApiController',
      1 => 'index',
    ),
    'authenticated' => false,
    'permission' => NULL,
    'plugin' => 'badge',
    'responses' =>
    array (
      'success' =>
      array (
        0 => 200,
      ),
      'errors' =>
      array (
        0 => 400,
        1 => 404,
        2 => 422,
      ),
    ),
  ),
  'api.v1.get.users.user_id.badges' =>
  array (
    'name' => 'api.v1.get.users.user_id.badges',
    'scope' => 'api',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'path' => '/api/v1/users/{userId}/badges',
    'callback' =>
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\BadgeApiController',
      1 => 'userBadges',
    ),
    'authenticated' => false,
    'permission' => NULL,
    'plugin' => 'badge',
    'responses' =>
    array (
      'success' =>
      array (
        0 => 200,
      ),
      'errors' =>
      array (
        0 => 400,
        1 => 404,
        2 => 422,
      ),
    ),
  ),
  'api.v1.get.users.user_id.badges.progress' =>
  array (
    'name' => 'api.v1.get.users.user_id.badges.progress',
    'scope' => 'api',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'path' => '/api/v1/users/{userId}/badges/progress',
    'callback' =>
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\BadgeApiController',
      1 => 'userBadgeProgress',
    ),
    'authenticated' => false,
    'permission' => NULL,
    'plugin' => 'badge',
    'responses' =>
    array (
      'success' =>
      array (
        0 => 200,
      ),
      'errors' =>
      array (
        0 => 400,
        1 => 404,
        2 => 422,
      ),
    ),
  ),
);
