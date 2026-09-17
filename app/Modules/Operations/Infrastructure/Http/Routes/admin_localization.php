<?php

declare(strict_types=1);

return array (
  'admin.languages' => 
  array (
    'name' => 'admin.languages',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminLanguageController',
      1 => 'index',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.languages',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/languages',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'language.view',
    'plugin' => NULL,
  ),
  'admin.languages.add' => 
  array (
    'name' => 'admin.languages.add',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminLanguageController',
      1 => 'add',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.languages_add',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/languages/add',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'language.edit',
    'plugin' => NULL,
  ),
  'admin.languages.store' => 
  array (
    'name' => 'admin.languages.store',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminLanguageController',
      1 => 'store',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.languages_store',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/languages',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'language.edit',
    'plugin' => NULL,
  ),
  'admin.languages.edit' => 
  array (
    'name' => 'admin.languages.edit',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminLanguageController',
      1 => 'edit',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.languages_edit',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/languages/edit/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'language.edit',
    'plugin' => NULL,
  ),
  'admin.languages.update' => 
  array (
    'name' => 'admin.languages.update',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminLanguageController',
      1 => 'update',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.languages_update',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/languages/update/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'language.edit',
    'plugin' => NULL,
  ),
  'admin.languages.default' => 
  array (
    'name' => 'admin.languages.default',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminLanguageController',
      1 => 'setDefault',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.languages_default',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/languages/default/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'language.edit',
    'plugin' => NULL,
  ),
  'admin.languages.bulk' => 
  array (
    'name' => 'admin.languages.bulk',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminLanguageController',
      1 => 'bulkAction',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.languages_bulk',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/languages/bulk',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'language.edit',
    'plugin' => NULL,
  ),
  'admin.localization.index' => 
  array (
    'name' => 'admin.localization.index',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminLocalizationController',
      1 => 'index',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.localization',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/localization',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'settings.view',
    'plugin' => NULL,
  ),
  'admin.localization.preview' => 
  array (
    'name' => 'admin.localization.preview',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminLocalizationController',
      1 => 'preview',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.localization_preview',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/localization/preview',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'settings.view',
    'plugin' => NULL,
  ),
  'admin.localization.update' => 
  array (
    'name' => 'admin.localization.update',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminLocalizationController',
      1 => 'update',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.localization',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/localization',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'settings.edit',
    'plugin' => NULL,
  ),
  'admin.localization.restore' => 
  array (
    'name' => 'admin.localization.restore',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminLocalizationController',
      1 => 'restore',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.localization_restore',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/localization/restore',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'settings.edit',
    'plugin' => NULL,
  ),
);
