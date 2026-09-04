<?php

declare(strict_types=1);

return array (
  'api.v1.get.notifications' => 
  array (
    'name' => 'api.v1.get.notifications',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'GET',
    ),
    'path' => '/api/v1/notifications',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\NotificationApiController',
      1 => 'index',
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
        1 => 404,
        2 => 422,
        3 => 401,
      ),
    ),
  ),
  'api.v1.get.notifications.unread_count' => 
  array (
    'name' => 'api.v1.get.notifications.unread_count',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'GET',
    ),
    'path' => '/api/v1/notifications/unread-count',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\NotificationApiController',
      1 => 'unreadCount',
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
        1 => 404,
        2 => 422,
        3 => 401,
      ),
    ),
  ),
  'api.v1.post.notifications.mark_all_read' => 
  array (
    'name' => 'api.v1.post.notifications.mark_all_read',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'POST',
    ),
    'path' => '/api/v1/notifications/mark-all-read',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\NotificationApiController',
      1 => 'markAllAsRead',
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
        1 => 404,
        2 => 422,
        3 => 401,
      ),
    ),
  ),
  'api.v1.post.notifications.id.read' => 
  array (
    'name' => 'api.v1.post.notifications.id.read',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'POST',
    ),
    'path' => '/api/v1/notifications/{id}/read',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\NotificationApiController',
      1 => 'markAsRead',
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
        1 => 404,
        2 => 422,
        3 => 401,
      ),
    ),
  ),
  'api.v1.get.notifications.preferences' => 
  array (
    'name' => 'api.v1.get.notifications.preferences',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'GET',
    ),
    'path' => '/api/v1/notifications/preferences',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\NotificationApiController',
      1 => 'getPreferences',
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
        1 => 404,
        2 => 422,
        3 => 401,
      ),
    ),
  ),
  'api.v1.post.notifications.preferences' => 
  array (
    'name' => 'api.v1.post.notifications.preferences',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'POST',
    ),
    'path' => '/api/v1/notifications/preferences',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\NotificationApiController',
      1 => 'updatePreferences',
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
        1 => 404,
        2 => 422,
        3 => 401,
      ),
    ),
  ),
  'api.v1.get.conversations' => 
  array (
    'name' => 'api.v1.get.conversations',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'GET',
    ),
    'path' => '/api/v1/conversations',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\ConversationApiController',
      1 => 'index',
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
        1 => 404,
        2 => 422,
        3 => 401,
      ),
    ),
  ),
  'api.v1.get.conversations.unread_count' => 
  array (
    'name' => 'api.v1.get.conversations.unread_count',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'GET',
    ),
    'path' => '/api/v1/conversations/unread-count',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\ConversationApiController',
      1 => 'unreadCount',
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
        1 => 404,
        2 => 422,
        3 => 401,
      ),
    ),
  ),
  'api.v1.post.conversations' => 
  array (
    'name' => 'api.v1.post.conversations',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'POST',
    ),
    'path' => '/api/v1/conversations',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\ConversationApiController',
      1 => 'store',
    ),
    'authenticated' => true,
    'permission' => NULL,
    'responses' => 
    array (
      'success' => 
      array (
        0 => 201,
      ),
      'errors' => 
      array (
        0 => 400,
        1 => 404,
        2 => 422,
        3 => 401,
      ),
    ),
  ),
  'api.v1.post.conversations.mark_all_read' => 
  array (
    'name' => 'api.v1.post.conversations.mark_all_read',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'POST',
    ),
    'path' => '/api/v1/conversations/mark-all-read',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\ConversationApiController',
      1 => 'markAllAsRead',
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
        1 => 404,
        2 => 422,
        3 => 401,
      ),
    ),
  ),
  'api.v1.get.conversations.id.messages' => 
  array (
    'name' => 'api.v1.get.conversations.id.messages',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'GET',
    ),
    'path' => '/api/v1/conversations/{id}/messages',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\ConversationApiController',
      1 => 'messages',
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
        1 => 404,
        2 => 422,
        3 => 401,
      ),
    ),
  ),
  'api.v1.post.conversations.id.messages' => 
  array (
    'name' => 'api.v1.post.conversations.id.messages',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'POST',
    ),
    'path' => '/api/v1/conversations/{id}/messages',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\ConversationApiController',
      1 => 'sendMessage',
    ),
    'authenticated' => true,
    'permission' => NULL,
    'responses' => 
    array (
      'success' => 
      array (
        0 => 201,
      ),
      'errors' => 
      array (
        0 => 400,
        1 => 404,
        2 => 422,
        3 => 401,
      ),
    ),
  ),
);
