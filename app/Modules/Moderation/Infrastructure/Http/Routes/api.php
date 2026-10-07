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
];
