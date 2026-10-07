<?php

declare(strict_types=1);

return  [
  'api.v1.post.theme.license.verify' =>
   [
    'name' => 'api.v1.post.theme.license.verify',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'POST',
    ],
    'path' => '/api/v1/theme/license/verify',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\ThemeMarketplaceApiController',
      1 => 'verifyLicense',
    ],
    'authenticated' => true,
    'permission' => 'theme.install',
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
  'api.v1.post.theme.compile' =>
   [
    'name' => 'api.v1.post.theme.compile',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'POST',
    ],
    'path' => '/api/v1/theme/compile',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\ThemeMarketplaceApiController',
      1 => 'compile',
    ],
    'authenticated' => true,
    'permission' => 'theme.install',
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
  'api.v1.get.theme.live.sync' =>
   [
    'name' => 'api.v1.get.theme.live.sync',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'GET',
    ],
    'path' => '/api/v1/theme/live-sync',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\ThemeMarketplaceApiController',
      1 => 'liveSync',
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
  'api.v1.get.user.theme.preferences' =>
   [
    'name' => 'api.v1.get.user.theme.preferences',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'GET',
    ],
    'path' => '/api/v1/user/theme-preferences',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\UserThemePreferenceApiController',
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
        1 => 401,
        2 => 403,
      ],
    ],
  ],
  'api.v1.put.user.theme.preferences' =>
   [
    'name' => 'api.v1.put.user.theme.preferences',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'PUT',
    ],
    'path' => '/api/v1/user/theme-preferences',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\UserThemePreferenceApiController',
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
        1 => 401,
        2 => 403,
      ],
    ],
  ],
  'api.v1.get.translations.overrides' =>
   [
    'name' => 'api.v1.get.translations.overrides',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'GET',
    ],
    'path' => '/api/v1/translations/overrides',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\TranslationOverrideApiController',
      1 => 'index',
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
        1 => 401,
        2 => 403,
      ],
    ],
  ],
  'api.v1.post.translations.overrides' =>
   [
    'name' => 'api.v1.post.translations.overrides',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'POST',
    ],
    'path' => '/api/v1/translations/overrides',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\TranslationOverrideApiController',
      1 => 'store',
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
        1 => 401,
        2 => 403,
        3 => 422,
      ],
    ],
  ],
  'api.v1.delete.translations.overrides' =>
   [
    'name' => 'api.v1.delete.translations.overrides',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'DELETE',
    ],
    'path' => '/api/v1/translations/overrides',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Api\\V1\\TranslationOverrideApiController',
      1 => 'delete',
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
        1 => 401,
        2 => 403,
        3 => 422,
      ],
    ],
  ],
];
