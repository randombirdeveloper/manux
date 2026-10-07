<?php

declare(strict_types=1);

return  [
  'api.v1.get.search.instant' =>
   [
    'name' => 'api.v1.get.search.instant',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'GET',
    ],
    'path' => '/api/v1/search/instant',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\InstantSearchApiController',
      1 => 'search',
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
        1 => 404,
        2 => 422,
      ],
    ],
  ],
  'api.v1.get.feed.discover' =>
   [
    'name' => 'api.v1.get.feed.discover',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'GET',
    ],
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\DiscoveryApiController',
      1 => 'discover',
    ],
    'path' => '/api/v1/feed/discover',
    'authenticated' => false,
    'permission' => null,
    'plugin' => null,
    'responses' =>
     [
      'success' =>
       [
        0 => 200,
      ],
      'errors' =>
       [
        0 => 400,
        1 => 403,
      ],
    ],
  ],
  'api.v1.get.user.feed-preferences' =>
   [
    'name' => 'api.v1.get.user.feed-preferences',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'GET',
    ],
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\DiscoveryApiController',
      1 => 'getPreferences',
    ],
    'path' => '/api/v1/user/feed-preferences',
    'authenticated' => true,
    'permission' => null,
    'plugin' => null,
    'responses' =>
     [
      'success' =>
       [
        0 => 200,
      ],
      'errors' =>
       [
        0 => 401,
      ],
    ],
  ],
  'api.v1.post.feed.events' =>
   [
    'name' => 'api.v1.post.feed.events',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'POST',
    ],
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\DiscoveryApiController',
      1 => 'recordEvents',
    ],
    'path' => '/api/v1/feed/events',
    'authenticated' => false,
    'permission' => null,
    'plugin' => null,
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
  'api.v1.post.feed.feedback' =>
   [
    'name' => 'api.v1.post.feed.feedback',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'POST',
    ],
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\DiscoveryApiController',
      1 => 'feedback',
    ],
    'path' => '/api/v1/feed/feedback',
    'authenticated' => true,
    'permission' => null,
    'plugin' => null,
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
  'api.v1.post.user.feed-preferences.reset-learning' =>
   [
    'name' => 'api.v1.post.user.feed-preferences.reset-learning',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'POST',
    ],
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\DiscoveryApiController',
      1 => 'resetLearning',
    ],
    'path' => '/api/v1/user/feed-preferences/reset-learning',
    'authenticated' => true,
    'permission' => null,
    'plugin' => null,
    'responses' =>
     [
      'success' =>
       [
        0 => 200,
      ],
      'errors' =>
       [
        0 => 401,
      ],
    ],
  ],
  'api.v1.put.user.feed-preferences' =>
   [
    'name' => 'api.v1.put.user.feed-preferences',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'PUT',
    ],
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\DiscoveryApiController',
      1 => 'updatePreferences',
    ],
    'path' => '/api/v1/user/feed-preferences',
    'authenticated' => true,
    'permission' => null,
    'plugin' => null,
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
];
