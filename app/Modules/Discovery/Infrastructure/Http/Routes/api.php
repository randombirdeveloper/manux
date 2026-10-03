<?php

declare(strict_types=1);

return array (
  'api.v1.get.search.instant' =>
  array (
    'name' => 'api.v1.get.search.instant',
    'scope' => 'api',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'path' => '/api/v1/search/instant',
    'callback' =>
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\InstantSearchApiController',
      1 => 'search',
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
        1 => 404,
        2 => 422,
      ),
    ),
  ),
  'api.v1.get.feed.discover' =>
  array (
    'name' => 'api.v1.get.feed.discover',
    'scope' => 'api',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'callback' =>
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\DiscoveryApiController',
      1 => 'discover',
    ),
    'path' => '/api/v1/feed/discover',
    'authenticated' => false,
    'permission' => NULL,
    'plugin' => NULL,
    'responses' =>
    array (
      'success' =>
      array (
        0 => 200,
      ),
      'errors' =>
      array (
        0 => 400,
        1 => 403,
      ),
    ),
  ),
  'api.v1.get.user.feed-preferences' =>
  array (
    'name' => 'api.v1.get.user.feed-preferences',
    'scope' => 'api',
    'methods' =>
    array (
      0 => 'GET',
    ),
    'callback' =>
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\DiscoveryApiController',
      1 => 'getPreferences',
    ),
    'path' => '/api/v1/user/feed-preferences',
    'authenticated' => true,
    'permission' => NULL,
    'plugin' => NULL,
    'responses' =>
    array (
      'success' =>
      array (
        0 => 200,
      ),
      'errors' =>
      array (
        0 => 401,
      ),
    ),
  ),
  'api.v1.post.feed.events' =>
  array (
    'name' => 'api.v1.post.feed.events',
    'scope' => 'api',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'callback' =>
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\DiscoveryApiController',
      1 => 'recordEvents',
    ),
    'path' => '/api/v1/feed/events',
    'authenticated' => false,
    'permission' => NULL,
    'plugin' => NULL,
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
  'api.v1.post.feed.feedback' =>
  array (
    'name' => 'api.v1.post.feed.feedback',
    'scope' => 'api',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'callback' =>
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\DiscoveryApiController',
      1 => 'feedback',
    ),
    'path' => '/api/v1/feed/feedback',
    'authenticated' => true,
    'permission' => NULL,
    'plugin' => NULL,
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
  'api.v1.post.user.feed-preferences.reset-learning' =>
  array (
    'name' => 'api.v1.post.user.feed-preferences.reset-learning',
    'scope' => 'api',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'callback' =>
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\DiscoveryApiController',
      1 => 'resetLearning',
    ),
    'path' => '/api/v1/user/feed-preferences/reset-learning',
    'authenticated' => true,
    'permission' => NULL,
    'plugin' => NULL,
    'responses' =>
    array (
      'success' =>
      array (
        0 => 200,
      ),
      'errors' =>
      array (
        0 => 401,
      ),
    ),
  ),
  'api.v1.put.user.feed-preferences' =>
  array (
    'name' => 'api.v1.put.user.feed-preferences',
    'scope' => 'api',
    'methods' =>
    array (
      0 => 'PUT',
    ),
    'callback' =>
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\DiscoveryApiController',
      1 => 'updatePreferences',
    ),
    'path' => '/api/v1/user/feed-preferences',
    'authenticated' => true,
    'permission' => NULL,
    'plugin' => NULL,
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
  'api.v1.get.activities.feed' => [
    'name' => 'api.v1.get.activities.feed',
    'scope' => 'api',
    'methods' => ['GET'],
    'callback' => ['App\\Http\\Controllers\\Api\\V1\\ActivityApiController', 'getFeed'],
    'path' => '/api/v1/activities/feed',
    'authenticated' => false,
    'permission' => null,
    'responses' => ['success' => [200], 'errors' => [400]],
  ],
  'api.v1.get.users.activities' => [
    'name' => 'api.v1.get.users.activities',
    'scope' => 'api',
    'methods' => ['GET'],
    'callback' => ['App\\Http\\Controllers\\Api\\V1\\ActivityApiController', 'getUserActivities'],
    'path' => '/api/v1/users/{userId}/activities',
    'authenticated' => false,
    'permission' => null,
    'responses' => ['success' => [200], 'errors' => [400, 404]],
  ],
);
