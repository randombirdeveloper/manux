<?php

declare(strict_types=1);

return  [
  'api.v1.get.notifications' =>
   [
    'name' => 'api.v1.get.notifications',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'GET',
    ],
    'path' => '/api/v1/notifications',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\NotificationApiController',
      1 => 'index',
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
        1 => 404,
        2 => 422,
        3 => 401,
      ],
    ],
  ],
  'api.v1.get.notifications.unread_count' =>
   [
    'name' => 'api.v1.get.notifications.unread_count',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'GET',
    ],
    'path' => '/api/v1/notifications/unread-count',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\NotificationApiController',
      1 => 'unreadCount',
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
        1 => 404,
        2 => 422,
        3 => 401,
      ],
    ],
  ],
  'api.v1.post.notifications.mark_all_read' =>
   [
    'name' => 'api.v1.post.notifications.mark_all_read',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'POST',
    ],
    'path' => '/api/v1/notifications/mark-all-read',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\NotificationApiController',
      1 => 'markAllAsRead',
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
        1 => 404,
        2 => 422,
        3 => 401,
      ],
    ],
  ],
  'api.v1.post.notifications.id.read' =>
   [
    'name' => 'api.v1.post.notifications.id.read',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'POST',
    ],
    'path' => '/api/v1/notifications/{id}/read',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\NotificationApiController',
      1 => 'markAsRead',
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
        1 => 404,
        2 => 422,
        3 => 401,
      ],
    ],
  ],
  'api.v1.get.notifications.preferences' =>
   [
    'name' => 'api.v1.get.notifications.preferences',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'GET',
    ],
    'path' => '/api/v1/notifications/preferences',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\NotificationApiController',
      1 => 'getPreferences',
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
        1 => 404,
        2 => 422,
        3 => 401,
      ],
    ],
  ],
  'api.v1.post.notifications.preferences' =>
   [
    'name' => 'api.v1.post.notifications.preferences',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'POST',
    ],
    'path' => '/api/v1/notifications/preferences',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\NotificationApiController',
      1 => 'updatePreferences',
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
        1 => 404,
        2 => 422,
        3 => 401,
      ],
    ],
  ],
];
