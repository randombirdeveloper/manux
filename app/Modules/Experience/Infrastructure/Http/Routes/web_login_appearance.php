<?php

declare(strict_types=1);

return  [
  'admin.login_appearance.index' =>
   [
    'name' => 'admin.login_appearance.index',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminLoginAppearanceController',
      1 => 'index',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.login_appearance',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/themes/login-appearance',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'theme.customize',
    'plugin' => null,
  ],
  'admin.login_appearance.update' =>
   [
    'name' => 'admin.login_appearance.update',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminLoginAppearanceController',
      1 => 'update',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.login_appearance_update',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/themes/login-appearance',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'theme.customize',
    'plugin' => null,
  ],
  'admin.login_appearance.reset' =>
   [
    'name' => 'admin.login_appearance.reset',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminLoginAppearanceController',
      1 => 'reset',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.login_appearance_reset',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/themes/login-appearance/reset',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'theme.customize',
    'plugin' => null,
  ],
  'admin.login_appearance.upload_poster' =>
   [
    'name' => 'admin.login_appearance.upload_poster',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminLoginAppearanceController',
      1 => 'uploadPoster',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.login_appearance_upload',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/themes/login-appearance/upload-poster',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'theme.customize',
    'plugin' => null,
  ],
  'admin.login_appearance.delete_poster' =>
   [
    'name' => 'admin.login_appearance.delete_poster',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminLoginAppearanceController',
      1 => 'deletePoster',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.login_appearance_delete',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/themes/login-appearance/delete-poster',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'theme.customize',
    'plugin' => null,
  ],
  'admin.login_appearance.preview' =>
   [
    'name' => 'admin.login_appearance.preview',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminLoginAppearanceController',
      1 => 'preview',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.login_appearance_preview',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/themes/login-appearance/preview',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'theme.customize',
    'plugin' => null,
  ],
];
