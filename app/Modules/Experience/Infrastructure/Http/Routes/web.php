<?php

declare(strict_types=1);

return array (
  'admin.themes.customize' => 
  array (
    'name' => 'admin.themes.customize',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Web\\AdminBuilderWebController',
      1 => 'customizer',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.themes_customize',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/themes/customize',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'theme.customize',
    'plugin' => NULL,
  ),
  'admin.ui_showcase' => 
  array (
    'name' => 'admin.ui_showcase',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminUiShowcaseController',
      1 => 'showcase',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.ui_showcase',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/ui-showcase',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'theme.view',
    'plugin' => NULL,
  ),
  'admin.themes' => 
  array (
    'name' => 'admin.themes',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminThemeController',
      1 => 'index',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.themes',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/themes',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'theme.view',
    'plugin' => NULL,
  ),
  'admin.themes.add' => 
  array (
    'name' => 'admin.themes.add',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminThemeController',
      1 => 'add',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.themes_add',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/themes/add',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'theme.install',
    'plugin' => NULL,
  ),
  'admin.themes.store' => 
  array (
    'name' => 'admin.themes.store',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminThemeController',
      1 => 'store',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.themes_store',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/themes',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'theme.install',
    'plugin' => NULL,
  ),
  'admin.themes.edit' => 
  array (
    'name' => 'admin.themes.edit',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminThemeController',
      1 => 'edit',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.themes_edit',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/themes/edit/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'theme.customize',
    'plugin' => NULL,
  ),
  'admin.themes.update' => 
  array (
    'name' => 'admin.themes.update',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminThemeController',
      1 => 'update',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.themes_update',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/themes/update/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'theme.customize',
    'plugin' => NULL,
  ),
  'admin.themes.activate' => 
  array (
    'name' => 'admin.themes.activate',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminThemeController',
      1 => 'activate',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.themes_activate',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/themes/activate/{id}',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'theme.customize',
    'plugin' => NULL,
  ),
  'admin.themes.bulk' => 
  array (
    'name' => 'admin.themes.bulk',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminThemeController',
      1 => 'bulkAction',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.themes_bulk',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/themes/bulk',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'theme.customize',
    'plugin' => NULL,
  ),
  'admin.media' => 
  array (
    'name' => 'admin.media',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminMediaController',
      1 => 'index',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.media',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/media',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => NULL,
  ),
  'admin.media.delete' => 
  array (
    'name' => 'admin.media.delete',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminMediaController',
      1 => 'delete',
    ),
    'methods' => 
    array (
      0 => 'DELETE',
    ),
    'href' => 'routes.media_delete',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/media/delete',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => NULL,
  ),
  'admin.media.clean' => 
  array (
    'name' => 'admin.media.clean',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminMediaController',
      1 => 'cleanOrphans',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.media_clean',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/media/clean',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => NULL,
  ),
);
