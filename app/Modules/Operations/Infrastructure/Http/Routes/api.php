<?php

declare(strict_types=1);

return  [
  'api.v1.post.upload' =>
   [
    'name' => 'api.v1.post.upload',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'POST',
    ],
    'path' => '/api/v1/upload',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\UploadApiController',
      1 => 'upload',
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
  'api.v2.get.version' =>
   [
    'name' => 'api.v2.get.version',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'GET',
    ],
    'path' => '/api/v2/version',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V2\\VersionApiController',
      1 => 'show',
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
  'docs.index' =>
   [
    'name' => 'docs.index',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'GET',
    ],
    'path' => '/api/docs',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\SwaggerUiController',
      1 => 'index',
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
  'docs.spec' =>
   [
    'name' => 'docs.spec',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'GET',
    ],
    'path' => '/api/docs/spec',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\SwaggerUiController',
      1 => 'spec',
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
  'api.v1.health' =>
   [
    'name' => 'api.v1.health',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'GET',
    ],
    'path' => '/api/health',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\HealthController',
      1 => 'health',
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
        0 => 503,
      ],
    ],
  ],
  'graphql' =>
   [
    'name' => 'graphql',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'POST',
      1 => 'GET',
    ],
    'path' => '/graphql',
    'callback' =>
     [
      0 => 'Manux\\Extension\\GraphQLApi\\GraphQLController',
      1 => 'handle',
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
        1 => 410,
      ],
    ],
  ],
  'api.v1.get.maintenance.status' => [
    'name' => 'api.v1.get.maintenance.status',
    'scope' => 'api',
    'methods' => ['GET'],
    'path' => '/api/v1/maintenance/status',
    'callback' => ['App\\Http\\Controllers\\Api\\V1\\MaintenanceApiController', 'status'],
    'authenticated' => false,
    'permission' => null,
  ],
  'api.v1.post.maintenance.bypass' => [
    'name' => 'api.v1.post.maintenance.bypass',
    'scope' => 'api',
    'methods' => ['POST'],
    'path' => '/api/v1/maintenance/bypass',
    'callback' => ['App\\Http\\Controllers\\Api\\V1\\MaintenanceApiController', 'bypass'],
    'authenticated' => false,
    'permission' => null,
  ],
  'api.v1.post.telemetry.web_vitals' => [
    'name' => 'api.v1.post.telemetry.web_vitals',
    'scope' => 'api',
    'methods' => ['POST'],
    'path' => '/api/v1/telemetry/web-vitals',
    'callback' => ['App\\Http\\Controllers\\Api\\V1\\WebVitalsController', 'collect'],
    'authenticated' => false,
    'permission' => null,
  ],
  'system.cron' => [
    'name' => 'system.cron',
    'scope' => 'api',
    'methods' => ['GET'],
    'path' => '/system/cron',
    'callback' => ['App\\Http\\Controllers\\System\\SystemCronController', 'run'],
    'authenticated' => false,
    'permission' => null,
  ],
  'system.realtime.poll' => [
    'name' => 'system.realtime.poll',
    'scope' => 'api',
    'methods' => ['GET'],
    'path' => '/system/realtime/poll',
    'callback' => ['App\\Http\\Controllers\\System\\RealtimePollController', 'poll'],
    'authenticated' => false,
    'permission' => null,
  ],
];
