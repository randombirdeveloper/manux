<?php

declare(strict_types=1);

return array (
  'api.v1.get.builder.components' => 
  array (
    'name' => 'api.v1.get.builder.components',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'GET',
    ),
    'path' => '/api/v1/builder/components',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\PageBuilderApiController',
      1 => 'components',
    ),
    'authenticated' => true,
    'permission' => 'theme.pagebuilder.use',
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
      ),
    ),
  ),
  'api.v1.get.builder.layouts' => 
  array (
    'name' => 'api.v1.get.builder.layouts',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'GET',
    ),
    'path' => '/api/v1/builder/layouts',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\PageBuilderApiController',
      1 => 'layouts',
    ),
    'authenticated' => true,
    'permission' => 'theme.pagebuilder.use',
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
      ),
    ),
  ),
  'api.v1.get.builder.layouts.slug' => 
  array (
    'name' => 'api.v1.get.builder.layouts.slug',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'GET',
    ),
    'path' => '/api/v1/builder/layouts/{slug}',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\PageBuilderApiController',
      1 => 'showLayout',
    ),
    'authenticated' => true,
    'permission' => 'theme.pagebuilder.use',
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
      ),
    ),
  ),
  'api.v1.get.theme.available' => 
  array (
    'name' => 'api.v1.get.theme.available',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'GET',
    ),
    'path' => '/api/v1/theme/available',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\ThemeCustomizerApiController',
      1 => 'availableThemes',
    ),
    'authenticated' => false,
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
      ),
    ),
  ),
  'api.v1.get.theme.presets' => 
  array (
    'name' => 'api.v1.get.theme.presets',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'GET',
    ),
    'path' => '/api/v1/theme/presets',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\ThemeEngineApiController',
      1 => 'presets',
    ),
    'authenticated' => false,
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
      ),
    ),
  ),
  'api.v1.get.theme.marketplace' => 
  array (
    'name' => 'api.v1.get.theme.marketplace',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'GET',
    ),
    'path' => '/api/v1/theme/marketplace',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\ThemeMarketplaceApiController',
      1 => 'marketplace',
    ),
    'authenticated' => false,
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
      ),
    ),
  ),
  'api.v1.post.builder.layouts' => 
  array (
    'name' => 'api.v1.post.builder.layouts',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'POST',
    ),
    'path' => '/api/v1/builder/layouts',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\PageBuilderApiController',
      1 => 'saveLayout',
    ),
    'authenticated' => true,
    'permission' => 'theme.pagebuilder.publish',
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
  'api.v1.delete.builder.layouts.slug' => 
  array (
    'name' => 'api.v1.delete.builder.layouts.slug',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'DELETE',
    ),
    'path' => '/api/v1/builder/layouts/{slug}',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\PageBuilderApiController',
      1 => 'deleteLayout',
    ),
    'authenticated' => true,
    'permission' => 'theme.pagebuilder.publish',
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
  'api.v1.post.builder.preview' => 
  array (
    'name' => 'api.v1.post.builder.preview',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'POST',
    ),
    'path' => '/api/v1/builder/preview',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\PageBuilderApiController',
      1 => 'preview',
    ),
    'authenticated' => true,
    'permission' => 'theme.pagebuilder.use',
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
  'api.v1.get.theme.customize' => 
  array (
    'name' => 'api.v1.get.theme.customize',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'GET',
    ),
    'path' => '/api/v1/theme/customize',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\ThemeCustomizerApiController',
      1 => 'getCustomizations',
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
  'api.v1.post.theme.customize' => 
  array (
    'name' => 'api.v1.post.theme.customize',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'POST',
    ),
    'path' => '/api/v1/theme/customize',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\ThemeCustomizerApiController',
      1 => 'saveCustomizations',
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
  'api.v1.post.theme.reset' => 
  array (
    'name' => 'api.v1.post.theme.reset',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'POST',
    ),
    'path' => '/api/v1/theme/reset',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\ThemeCustomizerApiController',
      1 => 'reset',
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
  'api.v1.post.theme.presets.apply' => 
  array (
    'name' => 'api.v1.post.theme.presets.apply',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'POST',
    ),
    'path' => '/api/v1/theme/presets/apply',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\ThemeEngineApiController',
      1 => 'applyPreset',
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
  'api.v1.post.theme.switch' => 
  array (
    'name' => 'api.v1.post.theme.switch',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'POST',
    ),
    'path' => '/api/v1/theme/switch',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Api\\V1\\ThemeEngineApiController',
      1 => 'switchTheme',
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
