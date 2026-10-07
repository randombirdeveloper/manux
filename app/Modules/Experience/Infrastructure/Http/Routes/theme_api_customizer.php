<?php

declare(strict_types=1);

return  [
  'api.v1.get.theme.available' =>
   [
    'name' => 'api.v1.get.theme.available',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'GET',
    ],
    'path' => '/api/v1/theme/available',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\ThemeCustomizerApiController',
      1 => 'availableThemes',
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
  'api.v1.get.theme.presets' =>
   [
    'name' => 'api.v1.get.theme.presets',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'GET',
    ],
    'path' => '/api/v1/theme/presets',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\ThemeEngineApiController',
      1 => 'presets',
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
  'api.v1.get.theme.marketplace' =>
   [
    'name' => 'api.v1.get.theme.marketplace',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'GET',
    ],
    'path' => '/api/v1/theme/marketplace',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\ThemeMarketplaceApiController',
      1 => 'marketplace',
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
  'api.v1.get.theme.customize' =>
   [
    'name' => 'api.v1.get.theme.customize',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'GET',
    ],
    'path' => '/api/v1/theme/customize',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\ThemeCustomizerApiController',
      1 => 'getCustomizations',
    ],
    'authenticated' => true,
    'permission' => 'theme.customize',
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
  'api.v1.post.theme.customize' =>
   [
    'name' => 'api.v1.post.theme.customize',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'POST',
    ],
    'path' => '/api/v1/theme/customize',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\ThemeCustomizerApiController',
      1 => 'saveCustomizations',
    ],
    'authenticated' => true,
    'permission' => 'theme.customize',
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
  'api.v1.post.theme.reset' =>
   [
    'name' => 'api.v1.post.theme.reset',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'POST',
    ],
    'path' => '/api/v1/theme/reset',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\ThemeCustomizerApiController',
      1 => 'reset',
    ],
    'authenticated' => true,
    'permission' => 'theme.customize',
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
  'api.v1.post.theme.presets.apply' =>
   [
    'name' => 'api.v1.post.theme.presets.apply',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'POST',
    ],
    'path' => '/api/v1/theme/presets/apply',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\ThemeEngineApiController',
      1 => 'applyPreset',
    ],
    'authenticated' => true,
    'permission' => 'theme.customize',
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
  'api.v1.post.theme.switch' =>
   [
    'name' => 'api.v1.post.theme.switch',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'POST',
    ],
    'path' => '/api/v1/theme/switch',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\ThemeEngineApiController',
      1 => 'switchTheme',
    ],
    'authenticated' => true,
    'permission' => 'theme.customize',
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
