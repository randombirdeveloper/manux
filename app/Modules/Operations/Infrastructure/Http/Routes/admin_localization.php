<?php

declare(strict_types=1);

return  [
  'admin.languages' =>
   [
    'name' => 'admin.languages',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminLanguageController',
      1 => 'index',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.languages',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/languages',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'language.view',
    'plugin' => null,
  ],
  'admin.languages.add' =>
   [
    'name' => 'admin.languages.add',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminLanguageController',
      1 => 'add',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.languages_add',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/languages/add',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'language.edit',
    'plugin' => null,
  ],
  'admin.languages.store' =>
   [
    'name' => 'admin.languages.store',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminLanguageController',
      1 => 'store',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.languages_store',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/languages',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'language.edit',
    'plugin' => null,
  ],
  'admin.languages.edit' =>
   [
    'name' => 'admin.languages.edit',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminLanguageController',
      1 => 'edit',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.languages_edit',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/languages/edit/{id}',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'language.edit',
    'plugin' => null,
  ],
  'admin.languages.update' =>
   [
    'name' => 'admin.languages.update',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminLanguageController',
      1 => 'update',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.languages_update',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/languages/update/{id}',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'language.edit',
    'plugin' => null,
  ],
  'admin.languages.default' =>
   [
    'name' => 'admin.languages.default',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminLanguageController',
      1 => 'setDefault',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.languages_default',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/languages/default/{id}',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'language.edit',
    'plugin' => null,
  ],
  'admin.languages.bulk' =>
   [
    'name' => 'admin.languages.bulk',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminLanguageController',
      1 => 'bulkAction',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.languages_bulk',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/languages/bulk',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'language.edit',
    'plugin' => null,
  ],
  'admin.localization.index' =>
   [
    'name' => 'admin.localization.index',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminLocalizationController',
      1 => 'index',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.localization',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/localization',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'settings.view',
    'plugin' => null,
  ],
  'admin.localization.preview' =>
   [
    'name' => 'admin.localization.preview',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminLocalizationController',
      1 => 'preview',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.localization_preview',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/localization/preview',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'settings.view',
    'plugin' => null,
  ],
  'admin.localization.update' =>
   [
    'name' => 'admin.localization.update',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminLocalizationController',
      1 => 'update',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.localization',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/localization',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'settings.edit',
    'plugin' => null,
  ],
  'admin.localization.restore' =>
   [
    'name' => 'admin.localization.restore',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminLocalizationController',
      1 => 'restore',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.localization_restore',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/localization/restore',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'settings.edit',
    'plugin' => null,
  ],
];
