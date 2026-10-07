<?php

declare(strict_types=1);

return  [
  'password.request' =>
   [
    'name' => 'password.request',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Web\\AuthWebController',
      1 => 'showForgotPassword',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.password_request',
    'prefix_href' => '',
    'slug' => '/forgot-password',
    'prefix_slug' => '',
    'middlewares' =>
     [
    ],
    'permission' => null,
    'plugin' => null,
  ],
  'password.email' =>
   [
    'name' => 'password.email',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Web\\AuthWebController',
      1 => 'forgotPassword',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.password_email',
    'prefix_href' => '',
    'slug' => '/forgot-password',
    'prefix_slug' => '',
    'middlewares' =>
     [
    ],
    'permission' => null,
    'plugin' => null,
  ],
  'password.reset' =>
   [
    'name' => 'password.reset',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Web\\AuthWebController',
      1 => 'showResetPassword',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.password_reset',
    'prefix_href' => '',
    'slug' => '/reset-password',
    'prefix_slug' => '',
    'middlewares' =>
     [
    ],
    'permission' => null,
    'plugin' => null,
  ],
  'password.update' =>
   [
    'name' => 'password.update',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Web\\AuthWebController',
      1 => 'resetPassword',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.password_update',
    'prefix_href' => '',
    'slug' => '/reset-password',
    'prefix_slug' => '',
    'middlewares' =>
     [
    ],
    'permission' => null,
    'plugin' => null,
  ],
  'verification.notice' =>
   [
    'name' => 'verification.notice',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Web\\AuthWebController',
      1 => 'showVerificationNotice',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.verification_notice',
    'prefix_href' => '',
    'slug' => '/verification-notice',
    'prefix_slug' => '',
    'middlewares' =>
     [
    ],
    'permission' => null,
    'plugin' => null,
  ],
  'verification.resend' =>
   [
    'name' => 'verification.resend',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Web\\AuthWebController',
      1 => 'resendVerification',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.verification_resend',
    'prefix_href' => '',
    'slug' => '/verification-resend',
    'prefix_slug' => '',
    'middlewares' =>
     [
    ],
    'permission' => null,
    'plugin' => null,
  ],
  'verification.show' =>
   [
    'name' => 'verification.show',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Web\\AuthWebController',
      1 => 'showVerificationConfirm',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.verification_show',
    'prefix_href' => '',
    'slug' => '/verify-email/{token}',
    'prefix_slug' => '',
    'middlewares' =>
     [
    ],
    'permission' => null,
    'plugin' => null,
  ],
  'verification.confirm' =>
   [
    'name' => 'verification.confirm',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Web\\AuthWebController',
      1 => 'confirmVerification',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.verification_confirm',
    'prefix_href' => '',
    'slug' => '/verify-email/{token}',
    'prefix_slug' => '',
    'middlewares' =>
     [
    ],
    'permission' => null,
    'plugin' => null,
  ],
  'auth.oauth.redirect' =>
   [
    'name' => 'auth.oauth.redirect',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Web\\AuthOAuthWebController',
      1 => 'redirect',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.oauth_redirect',
    'prefix_href' => '',
    'slug' => '/auth/oauth/{provider}',
    'prefix_slug' => '',
    'middlewares' =>
     [
    ],
    'permission' => null,
    'plugin' => null,
  ],
  'auth.oauth.callback' =>
   [
    'name' => 'auth.oauth.callback',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Web\\AuthOAuthWebController',
      1 => 'callback',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.oauth_callback',
    'prefix_href' => '',
    'slug' => '/auth/oauth/{provider}/callback',
    'prefix_slug' => '',
    'middlewares' =>
     [
    ],
    'permission' => null,
    'plugin' => null,
  ],
];
