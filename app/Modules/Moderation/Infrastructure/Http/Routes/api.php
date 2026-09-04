<?php

declare(strict_types=1);

return array (
  'api.v1.post.reports' => 
  array (
    'name' => 'api.v1.post.reports',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'POST',
    ),
    'path' => '/api/v1/reports',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\ReportApiController',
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
  'api.v1.get.admin.audit_logs' => 
  array (
    'name' => 'api.v1.get.admin.audit_logs',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'GET',
    ),
    'path' => '/api/v1/admin/audit-logs',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\AuditApiController',
      1 => 'index',
    ),
    'authenticated' => true,
    'permission' => 'system.admin_access',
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
        4 => 403,
      ),
    ),
  ),
);
