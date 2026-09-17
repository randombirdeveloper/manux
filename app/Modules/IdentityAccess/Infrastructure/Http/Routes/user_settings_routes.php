<?php

declare(strict_types=1);

return array (
  'user.sessions.index' => 
  array (
    'name' => 'user.sessions.index',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Web\\UserSessionController',
      1 => 'index',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.user_sessions',
    'prefix_href' => '',
    'slug' => '/user/sessions',
    'prefix_slug' => '',
    'middlewares' => 
    array (
    ),
    'permission' => NULL,
    'plugin' => NULL,
  ),
  'user.sessions.destroy' => 
  array (
    'name' => 'user.sessions.destroy',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Web\\UserSessionController',
      1 => 'destroy',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.user_sessions_destroy',
    'prefix_href' => '',
    'slug' => '/user/sessions/destroy/{id}',
    'prefix_slug' => '',
    'middlewares' => 
    array (
    ),
    'permission' => NULL,
    'plugin' => NULL,
  ),
  'user.sessions.destroy_others' => 
  array (
    'name' => 'user.sessions.destroy_others',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Web\\UserSessionController',
      1 => 'destroyOthers',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.user_sessions_destroy_others',
    'prefix_href' => '',
    'slug' => '/user/sessions/destroy-others',
    'prefix_slug' => '',
    'middlewares' => 
    array (
    ),
    'permission' => NULL,
    'plugin' => NULL,
  ),
  'user.settings.index' => 
  array (
    'name' => 'user.settings.index',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Web\\UserSettingsWebController',
      1 => 'index',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.user_settings',
    'prefix_href' => '',
    'slug' => '/user/settings',
    'prefix_slug' => '',
    'middlewares' => 
    array (
    ),
    'permission' => NULL,
    'plugin' => NULL,
    'navigation' => 
    array (
      'profile' => true,
    ),
  ),
  'user.settings.general' => 
  array (
    'name' => 'user.settings.general',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Web\\UserSettingsWebController',
      1 => 'general',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.user_settings_general',
    'prefix_href' => '',
    'slug' => '/user/settings/general',
    'prefix_slug' => '',
    'middlewares' => 
    array (
    ),
    'permission' => NULL,
    'plugin' => NULL,
    'navigation' => 
    array (
      'profile' => true,
    ),
  ),
  'user.settings.appearance' => 
  array (
    'name' => 'user.settings.appearance',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Web\\UserSettingsWebController',
      1 => 'appearance',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.user_settings_appearance',
    'prefix_href' => '',
    'slug' => '/user/settings/appearance',
    'prefix_slug' => '',
    'middlewares' => 
    array (
    ),
    'permission' => NULL,
    'plugin' => NULL,
    'navigation' => 
    array (
      'profile' => true,
    ),
  ),
  'user.settings.security' => 
  array (
    'name' => 'user.settings.security',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Web\\UserSettingsWebController',
      1 => 'security',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.user_settings_security',
    'prefix_href' => '',
    'slug' => '/user/settings/security',
    'prefix_slug' => '',
    'middlewares' => 
    array (
    ),
    'permission' => NULL,
    'plugin' => NULL,
    'navigation' => 
    array (
      'profile' => true,
    ),
  ),
  'user.settings.privacy' => 
  array (
    'name' => 'user.settings.privacy',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Web\\UserSettingsWebController',
      1 => 'privacy',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.user_settings_privacy',
    'prefix_href' => '',
    'slug' => '/user/settings/privacy',
    'prefix_slug' => '',
    'middlewares' => 
    array (
    ),
    'permission' => NULL,
    'plugin' => NULL,
    'navigation' => 
    array (
      'profile' => true,
    ),
  ),
  'user.settings.preferences' => 
  array (
    'name' => 'user.settings.preferences',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Web\\UserSettingsWebController',
      1 => 'preferences',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.user_settings_preferences',
    'prefix_href' => '',
    'slug' => '/user/settings/preferences',
    'prefix_slug' => '',
    'middlewares' => 
    array (
    ),
    'permission' => NULL,
    'plugin' => NULL,
    'navigation' => 
    array (
      'profile' => true,
    ),
  ),
  'user.settings.friends' => 
  array (
    'name' => 'user.settings.friends',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Web\\UserSettingsWebController',
      1 => 'friends',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.user_settings_friends',
    'prefix_href' => '',
    'slug' => '/user/settings/friends',
    'prefix_slug' => '',
    'middlewares' => 
    array (
    ),
    'permission' => NULL,
    'plugin' => NULL,
    'navigation' => 
    array (
      'profile' => true,
    ),
  ),
  'user.email_change.confirm' => 
  array (
    'name' => 'user.email_change.confirm',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Web\\UserSettingsWebController',
      1 => 'showEmailConfirm',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.user_email_change_confirm',
    'prefix_href' => '',
    'slug' => '/user/email-change/confirm/{token}',
    'prefix_slug' => '',
    'middlewares' => 
    array (
    ),
    'permission' => NULL,
    'plugin' => NULL,
  ),
  'user.email_change.confirm.post' => 
  array (
    'name' => 'user.email_change.confirm.post',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Web\\UserSettingsWebController',
      1 => 'confirmEmailChange',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.user_email_change_confirm_post',
    'prefix_href' => '',
    'slug' => '/user/email-change/confirm/{token}',
    'prefix_slug' => '',
    'middlewares' => 
    array (
    ),
    'permission' => NULL,
    'plugin' => NULL,
  ),
);
