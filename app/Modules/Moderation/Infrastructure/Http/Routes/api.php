<?php

declare(strict_types=1);

return  [
  'api.v1.post.reports' =>
   [
    'name' => 'api.v1.post.reports',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'POST',
    ],
    'path' => '/api/v1/reports',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\ReportApiController',
      1 => 'store',
    ],
    'authenticated' => true,
    'permission' => null,
    'responses' =>
     [
      'success' =>
       [
        0 => 201,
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
  'api.v1.get.admin.audit_logs' =>
   [
    'name' => 'api.v1.get.admin.audit_logs',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'GET',
    ],
    'path' => '/api/v1/admin/audit-logs',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\AuditApiController',
      1 => 'index',
    ],
    'authenticated' => true,
    'permission' => 'system.admin_access',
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
        4 => 403,
      ],
    ],
  ],
  'api.v1.get.profile.moderation_info' =>
   [
    'name' => 'api.v1.get.profile.moderation_info',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'GET',
    ],
    'path' => '/api/v1/profile/{id}/moderation-info',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\ProfileModerationApiController',
      1 => 'info',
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
        0 => 401,
        1 => 403,
        2 => 404,
      ],
    ],
  ],
  'api.v1.post.profile.warn' =>
   [
    'name' => 'api.v1.post.profile.warn',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'POST',
    ],
    'path' => '/api/v1/profile/{id}/warn',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\ProfileModerationApiController',
      1 => 'warn',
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
        2 => 403,
        3 => 404,
        4 => 422,
      ],
    ],
  ],
  'api.v1.post.profile.ban' =>
   [
    'name' => 'api.v1.post.profile.ban',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'POST',
    ],
    'path' => '/api/v1/profile/{id}/ban',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\ProfileModerationApiController',
      1 => 'ban',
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
        2 => 403,
        3 => 404,
        4 => 422,
      ],
    ],
  ],
  'api.v1.post.profile.revoke_ban' =>
   [
    'name' => 'api.v1.post.profile.revoke_ban',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'POST',
    ],
    'path' => '/api/v1/profile/{id}/revoke-ban/{banId}',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\ProfileModerationApiController',
      1 => 'revokeBan',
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
        2 => 403,
        3 => 404,
      ],
    ],
  ],
  'api.v1.post.profile.revoke_warning' =>
   [
    'name' => 'api.v1.post.profile.revoke_warning',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'POST',
    ],
    'path' => '/api/v1/profile/{id}/revoke-warning/{warningId}',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\ProfileModerationApiController',
      1 => 'revokeWarning',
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
        2 => 403,
        3 => 404,
      ],
    ],
  ],
  'api.v1.post.profile.change_role' =>
   [
    'name' => 'api.v1.post.profile.change_role',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'POST',
    ],
    'path' => '/api/v1/profile/{id}/change-role',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\ProfileModerationApiController',
      1 => 'changeRole',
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
        2 => 403,
        3 => 404,
        4 => 422,
      ],
    ],
  ],
];

