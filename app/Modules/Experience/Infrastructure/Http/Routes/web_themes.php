<?php

declare(strict_types=1);

return  [
  'admin.themes.customize' =>
   [
    'name' => 'admin.themes.customize',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Web\\AdminBuilderWebController',
      1 => 'customizer',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.themes_customize',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/themes/customize',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'theme.customize',
    'plugin' => null,
  ],
  'admin.ui_showcase' =>
   [
    'name' => 'admin.ui_showcase',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminUiShowcaseController',
      1 => 'showcase',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.ui_showcase',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/ui-showcase',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'theme.view',
    'plugin' => null,
  ],
  'admin.themes' =>
   [
    'name' => 'admin.themes',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminThemeController',
      1 => 'index',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.themes',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/themes',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'theme.view',
    'plugin' => null,
  ],
  'admin.themes.add' =>
   [
    'name' => 'admin.themes.add',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminThemeController',
      1 => 'add',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.themes_add',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/themes/add',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'theme.install',
    'plugin' => null,
  ],
  'admin.themes.store' =>
   [
    'name' => 'admin.themes.store',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminThemeController',
      1 => 'store',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.themes_store',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/themes',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'theme.install',
    'plugin' => null,
  ],
  'admin.themes.edit' =>
   [
    'name' => 'admin.themes.edit',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminThemeController',
      1 => 'edit',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.themes_edit',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/themes/edit/{id}',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'theme.customize',
    'plugin' => null,
  ],
  'admin.themes.update' =>
   [
    'name' => 'admin.themes.update',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminThemeController',
      1 => 'update',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.themes_update',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/themes/update/{id}',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'theme.customize',
    'plugin' => null,
  ],
  'admin.themes.activate' =>
   [
    'name' => 'admin.themes.activate',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminThemeController',
      1 => 'activate',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.themes_activate',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/themes/activate/{id}',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'theme.customize',
    'plugin' => null,
  ],
  'admin.themes.bulk' =>
   [
    'name' => 'admin.themes.bulk',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminThemeController',
      1 => 'bulkAction',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.themes_bulk',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/themes/bulk',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'theme.customize',
    'plugin' => null,
  ],
];
