<?php

declare(strict_types=1);

return array (
  'api.v1.post.theme.license.verify' => 
  array (
    'name' => 'api.v1.post.theme.license.verify',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'POST',
    ),
    'path' => '/api/v1/theme/license/verify',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\ThemeMarketplaceApiController',
      1 => 'verifyLicense',
    ),
    'authenticated' => true,
    'permission' => 'theme.install',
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
  'api.v1.post.theme.compile' => 
  array (
    'name' => 'api.v1.post.theme.compile',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'POST',
    ),
    'path' => '/api/v1/theme/compile',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\ThemeMarketplaceApiController',
      1 => 'compile',
    ),
    'authenticated' => true,
    'permission' => 'theme.install',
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
  'api.v1.get.theme.live.sync' => 
  array (
    'name' => 'api.v1.get.theme.live.sync',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'GET',
    ),
    'path' => '/api/v1/theme/live-sync',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\ThemeMarketplaceApiController',
      1 => 'liveSync',
    ),
    'authenticated' => true,
    'permission' => 'theme.customize',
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
  'api.v1.get.user.theme.preferences' => 
  array (
    'name' => 'api.v1.get.user.theme.preferences',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'GET',
    ),
    'path' => '/api/v1/user/theme-preferences',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\UserThemePreferenceApiController',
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
        1 => 401,
        2 => 403,
      ),
    ),
  ),
  'api.v1.put.user.theme.preferences' => 
  array (
    'name' => 'api.v1.put.user.theme.preferences',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'PUT',
    ),
    'path' => '/api/v1/user/theme-preferences',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\UserThemePreferenceApiController',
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
        1 => 401,
        2 => 403,
      ),
    ),
  ),
  'api.v1.get.translations.overrides' => 
  array (
    'name' => 'api.v1.get.translations.overrides',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'GET',
    ),
    'path' => '/api/v1/translations/overrides',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\TranslationOverrideApiController',
      1 => 'index',
    ),
    'authenticated' => true,
    'permission' => 'theme.customize',
    'responses' => 
    array (
      'success' => 
      array (
        0 => 200,
      ),
      'errors' => 
      array (
        0 => 400,
        1 => 401,
        2 => 403,
      ),
    ),
  ),
  'api.v1.post.translations.overrides' => 
  array (
    'name' => 'api.v1.post.translations.overrides',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'POST',
    ),
    'path' => '/api/v1/translations/overrides',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\TranslationOverrideApiController',
      1 => 'store',
    ),
    'authenticated' => true,
    'permission' => 'theme.customize',
    'responses' => 
    array (
      'success' => 
      array (
        0 => 200,
      ),
      'errors' => 
      array (
        0 => 400,
        1 => 401,
        2 => 403,
        3 => 422,
      ),
    ),
  ),
  'api.v1.delete.translations.overrides' => 
  array (
    'name' => 'api.v1.delete.translations.overrides',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'DELETE',
    ),
    'path' => '/api/v1/translations/overrides',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\TranslationOverrideApiController',
      1 => 'delete',
    ),
    'authenticated' => true,
    'permission' => 'theme.customize',
    'responses' => 
    array (
      'success' => 
      array (
        0 => 200,
      ),
      'errors' => 
      array (
        0 => 400,
        1 => 401,
        2 => 403,
        3 => 422,
      ),
    ),
  ),
);
