<?php

declare(strict_types=1);

return array (
  'password.request' => 
  array (
    'name' => 'password.request',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Web\\AuthWebController',
      1 => 'showForgotPassword',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.password_request',
    'prefix_href' => '',
    'slug' => '/forgot-password',
    'prefix_slug' => '',
    'middlewares' => 
    array (
    ),
    'permission' => NULL,
    'plugin' => NULL,
  ),
  'password.email' => 
  array (
    'name' => 'password.email',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Web\\AuthWebController',
      1 => 'forgotPassword',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.password_email',
    'prefix_href' => '',
    'slug' => '/forgot-password',
    'prefix_slug' => '',
    'middlewares' => 
    array (
    ),
    'permission' => NULL,
    'plugin' => NULL,
  ),
  'password.reset' => 
  array (
    'name' => 'password.reset',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Web\\AuthWebController',
      1 => 'showResetPassword',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.password_reset',
    'prefix_href' => '',
    'slug' => '/reset-password',
    'prefix_slug' => '',
    'middlewares' => 
    array (
    ),
    'permission' => NULL,
    'plugin' => NULL,
  ),
  'password.update' => 
  array (
    'name' => 'password.update',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Web\\AuthWebController',
      1 => 'resetPassword',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.password_update',
    'prefix_href' => '',
    'slug' => '/reset-password',
    'prefix_slug' => '',
    'middlewares' => 
    array (
    ),
    'permission' => NULL,
    'plugin' => NULL,
  ),
  'verification.notice' => 
  array (
    'name' => 'verification.notice',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Web\\AuthWebController',
      1 => 'showVerificationNotice',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.verification_notice',
    'prefix_href' => '',
    'slug' => '/verification-notice',
    'prefix_slug' => '',
    'middlewares' => 
    array (
    ),
    'permission' => NULL,
    'plugin' => NULL,
  ),
  'verification.resend' => 
  array (
    'name' => 'verification.resend',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Web\\AuthWebController',
      1 => 'resendVerification',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.verification_resend',
    'prefix_href' => '',
    'slug' => '/verification-resend',
    'prefix_slug' => '',
    'middlewares' => 
    array (
    ),
    'permission' => NULL,
    'plugin' => NULL,
  ),
  'verification.show' => 
  array (
    'name' => 'verification.show',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Web\\AuthWebController',
      1 => 'showVerificationConfirm',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.verification_show',
    'prefix_href' => '',
    'slug' => '/verify-email/{token}',
    'prefix_slug' => '',
    'middlewares' => 
    array (
    ),
    'permission' => NULL,
    'plugin' => NULL,
  ),
  'verification.confirm' => 
  array (
    'name' => 'verification.confirm',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Web\\AuthWebController',
      1 => 'confirmVerification',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.verification_confirm',
    'prefix_href' => '',
    'slug' => '/verify-email/{token}',
    'prefix_slug' => '',
    'middlewares' => 
    array (
    ),
    'permission' => NULL,
    'plugin' => NULL,
  ),
  'auth.oauth.redirect' => 
  array (
    'name' => 'auth.oauth.redirect',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Web\\AuthOAuthWebController',
      1 => 'redirect',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.oauth_redirect',
    'prefix_href' => '',
    'slug' => '/auth/oauth/{provider}',
    'prefix_slug' => '',
    'middlewares' => 
    array (
    ),
    'permission' => NULL,
    'plugin' => NULL,
  ),
  'auth.oauth.callback' => 
  array (
    'name' => 'auth.oauth.callback',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Web\\AuthOAuthWebController',
      1 => 'callback',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.oauth_callback',
    'prefix_href' => '',
    'slug' => '/auth/oauth/{provider}/callback',
    'prefix_slug' => '',
    'middlewares' => 
    array (
    ),
    'permission' => NULL,
    'plugin' => NULL,
  ),
);
