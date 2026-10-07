<?php

declare(strict_types=1);

return  [
  'user.sessions.index' =>
   [
    'name' => 'user.sessions.index',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Web\\UserSessionController',
      1 => 'index',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.user_sessions',
    'prefix_href' => '',
    'slug' => '/user/sessions',
    'prefix_slug' => '',
    'middlewares' =>
     [
    ],
    'permission' => null,
    'plugin' => null,
  ],
  'user.sessions.destroy' =>
   [
    'name' => 'user.sessions.destroy',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Web\\UserSessionController',
      1 => 'destroy',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.user_sessions_destroy',
    'prefix_href' => '',
    'slug' => '/user/sessions/destroy/{id}',
    'prefix_slug' => '',
    'middlewares' =>
     [
    ],
    'permission' => null,
    'plugin' => null,
  ],
  'user.sessions.destroy_others' =>
   [
    'name' => 'user.sessions.destroy_others',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Web\\UserSessionController',
      1 => 'destroyOthers',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.user_sessions_destroy_others',
    'prefix_href' => '',
    'slug' => '/user/sessions/destroy-others',
    'prefix_slug' => '',
    'middlewares' =>
     [
    ],
    'permission' => null,
    'plugin' => null,
  ],
  'user.settings.index' =>
   [
    'name' => 'user.settings.index',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Web\\UserSettingsWebController',
      1 => 'index',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.user_settings',
    'prefix_href' => '',
    'slug' => '/user/settings',
    'prefix_slug' => '',
    'middlewares' =>
     [
    ],
    'permission' => null,
    'plugin' => null,
    'navigation' =>
     [
      'profile' => true,
    ],
  ],
  'user.settings.general' =>
   [
    'name' => 'user.settings.general',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Web\\UserSettingsWebController',
      1 => 'general',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.user_settings_general',
    'prefix_href' => '',
    'slug' => '/user/settings/general',
    'prefix_slug' => '',
    'middlewares' =>
     [
    ],
    'permission' => null,
    'plugin' => null,
    'navigation' =>
     [
      'profile' => true,
    ],
  ],
  'user.settings.appearance' =>
   [
    'name' => 'user.settings.appearance',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Web\\UserSettingsWebController',
      1 => 'appearance',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.user_settings_appearance',
    'prefix_href' => '',
    'slug' => '/user/settings/appearance',
    'prefix_slug' => '',
    'middlewares' =>
     [
    ],
    'permission' => null,
    'plugin' => null,
    'navigation' =>
     [
      'profile' => true,
    ],
  ],
  'user.settings.security' =>
   [
    'name' => 'user.settings.security',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Web\\UserSettingsWebController',
      1 => 'security',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.user_settings_security',
    'prefix_href' => '',
    'slug' => '/user/settings/security',
    'prefix_slug' => '',
    'middlewares' =>
     [
    ],
    'permission' => null,
    'plugin' => null,
    'navigation' =>
     [
      'profile' => true,
    ],
  ],
  'user.settings.privacy' =>
   [
    'name' => 'user.settings.privacy',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Web\\UserSettingsWebController',
      1 => 'privacy',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.user_settings_privacy',
    'prefix_href' => '',
    'slug' => '/user/settings/privacy',
    'prefix_slug' => '',
    'middlewares' =>
     [
    ],
    'permission' => null,
    'plugin' => null,
    'navigation' =>
     [
      'profile' => true,
    ],
  ],
  'user.settings.preferences' =>
   [
    'name' => 'user.settings.preferences',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Web\\UserSettingsWebController',
      1 => 'preferences',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.user_settings_preferences',
    'prefix_href' => '',
    'slug' => '/user/settings/preferences',
    'prefix_slug' => '',
    'middlewares' =>
     [
    ],
    'permission' => null,
    'plugin' => null,
    'navigation' =>
     [
      'profile' => true,
    ],
  ],
  'user.settings.friends' =>
   [
    'name' => 'user.settings.friends',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Web\\UserSettingsWebController',
      1 => 'friends',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.user_settings_friends',
    'prefix_href' => '',
    'slug' => '/user/settings/friends',
    'prefix_slug' => '',
    'middlewares' =>
     [
    ],
    'permission' => null,
    'plugin' => null,
    'navigation' =>
     [
      'profile' => true,
    ],
  ],
  'user.email_change.confirm' =>
   [
    'name' => 'user.email_change.confirm',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Web\\UserSettingsWebController',
      1 => 'showEmailConfirm',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.user_email_change_confirm',
    'prefix_href' => '',
    'slug' => '/user/email-change/confirm/{token}',
    'prefix_slug' => '',
    'middlewares' =>
     [
    ],
    'permission' => null,
    'plugin' => null,
  ],
  'user.email_change.confirm.post' =>
   [
    'name' => 'user.email_change.confirm.post',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Web\\UserSettingsWebController',
      1 => 'confirmEmailChange',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.user_email_change_confirm_post',
    'prefix_href' => '',
    'slug' => '/user/email-change/confirm/{token}',
    'prefix_slug' => '',
    'middlewares' =>
     [
    ],
    'permission' => null,
    'plugin' => null,
  ],
];
