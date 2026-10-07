<?php

declare(strict_types=1);

return [
  'api.v1.post.migration.analyze' => [
    'name' => 'api.v1.post.migration.analyze',
    'scope' => 'api',
    'methods' => ['POST'],
    'path' => '/api/v1/migration/analyze',
    'callback' => [
      0 => 'App\\Modules\\Migration\\Infrastructure\\Http\\Controllers\\Api\\MigrationApiController',
      1 => 'analyze',
    ],
    'authenticated' => true,
    'permission' => 'migration.manage',
    'responses' => [
      'success' => [200],
      'errors' => [400, 401, 403, 404, 422, 500],
    ],
  ],
  'api.v1.post.migration.runs' => [
    'name' => 'api.v1.post.migration.runs',
    'scope' => 'api',
    'methods' => ['POST'],
    'path' => '/api/v1/migration/runs',
    'callback' => [
      0 => 'App\\Modules\\Migration\\Infrastructure\\Http\\Controllers\\Api\\MigrationApiController',
      1 => 'createRun',
    ],
    'authenticated' => true,
    'permission' => 'migration.manage',
    'responses' => [
      'success' => [201],
      'errors' => [400, 401, 403, 404, 422, 500],
    ],
  ],
  'api.v1.post.migration.runs.uuid.selection' => [
    'name' => 'api.v1.post.migration.runs.uuid.selection',
    'scope' => 'api',
    'methods' => ['POST'],
    'path' => '/api/v1/migration/runs/{uuid}/selection',
    'callback' => [
      0 => 'App\\Modules\\Migration\\Infrastructure\\Http\\Controllers\\Api\\MigrationApiController',
      1 => 'saveSelection',
    ],
    'authenticated' => true,
    'permission' => 'migration.manage',
    'responses' => [
      'success' => [200],
      'errors' => [400, 401, 403, 404, 422, 500],
    ],
  ],
  'api.v1.post.migration.runs.uuid.start' => [
    'name' => 'api.v1.post.migration.runs.uuid.start',
    'scope' => 'api',
    'methods' => ['POST'],
    'path' => '/api/v1/migration/runs/{uuid}/start',
    'callback' => [
      0 => 'App\\Modules\\Migration\\Infrastructure\\Http\\Controllers\\Api\\MigrationApiController',
      1 => 'startRun',
    ],
    'authenticated' => true,
    'permission' => 'migration.manage',
    'responses' => [
      'success' => [200],
      'errors' => [400, 401, 403, 404, 422, 500],
    ],
  ],
  'api.v1.get.migration.runs.uuid.status' => [
    'name' => 'api.v1.get.migration.runs.uuid.status',
    'scope' => 'api',
    'methods' => ['GET'],
    'path' => '/api/v1/migration/runs/{uuid}/status',
    'callback' => [
      0 => 'App\\Modules\\Migration\\Infrastructure\\Http\\Controllers\\Api\\MigrationApiController',
      1 => 'getStatus',
    ],
    'authenticated' => true,
    'permission' => 'migration.manage',
    'responses' => [
      'success' => [200],
      'errors' => [400, 401, 403, 404, 422, 500],
    ],
  ],
  'api.v1.post.migration.runs.uuid.validate' => [
    'name' => 'api.v1.post.migration.runs.uuid.validate',
    'scope' => 'api',
    'methods' => ['POST'],
    'path' => '/api/v1/migration/runs/{uuid}/validate',
    'callback' => [
      0 => 'App\\Modules\\Migration\\Infrastructure\\Http\\Controllers\\Api\\MigrationApiController',
      1 => 'validateRun',
    ],
    'authenticated' => true,
    'permission' => 'migration.manage',
    'responses' => [
      'success' => [200],
      'errors' => [400, 401, 403, 404, 422, 500],
    ],
  ],
  'api.v1.post.migration.runs.uuid.cutover' => [
    'name' => 'api.v1.post.migration.runs.uuid.cutover',
    'scope' => 'api',
    'methods' => ['POST'],
    'path' => '/api/v1/migration/runs/{uuid}/cutover',
    'callback' => [
      0 => 'App\\Modules\\Migration\\Infrastructure\\Http\\Controllers\\Api\\MigrationApiController',
      1 => 'cutover',
    ],
    'authenticated' => true,
    'permission' => 'migration.manage',
    'responses' => [
      'success' => [200],
      'errors' => [400, 401, 403, 404, 422, 500],
    ],
  ],
  'api.v1.post.migration.runs.uuid.rollback' => [
    'name' => 'api.v1.post.migration.runs.uuid.rollback',
    'scope' => 'api',
    'methods' => ['POST'],
    'path' => '/api/v1/migration/runs/{uuid}/rollback',
    'callback' => [
      0 => 'App\\Modules\\Migration\\Infrastructure\\Http\\Controllers\\Api\\MigrationApiController',
      1 => 'rollback',
    ],
    'authenticated' => true,
    'permission' => 'migration.manage',
    'responses' => [
      'success' => [200],
      'errors' => [400, 401, 403, 404, 422, 500],
    ],
  ],
];
