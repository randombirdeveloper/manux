<?php

declare(strict_types=1);

return  [
  '2fa.setup' =>
   [
    'name' => '2fa.setup',
    'callback' =>
     [
      0 => 'App\\Plugins\\TwoFactorAuthPlugin\\Controllers\\TwoFactorAuthController',
      1 => 'showSetup',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.two_factor_setup',
    'prefix_href' => '',
    'slug' => '/2fa/setup',
    'prefix_slug' => '',
    'middlewares' =>
     [
    ],
    'permission' => null,
    'plugin' => 'two-factor-auth',
  ],
  '2fa.verify' =>
   [
    'name' => '2fa.verify',
    'callback' =>
     [
      0 => 'App\\Plugins\\TwoFactorAuthPlugin\\Controllers\\TwoFactorAuthController',
      1 => 'verifyAndEnable',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.two_factor_verify',
    'prefix_href' => '',
    'slug' => '/2fa/verify',
    'prefix_slug' => '',
    'middlewares' =>
     [
    ],
    'permission' => null,
    'plugin' => 'two-factor-auth',
  ],
  '2fa.disable' =>
   [
    'name' => '2fa.disable',
    'callback' =>
     [
      0 => 'App\\Plugins\\TwoFactorAuthPlugin\\Controllers\\TwoFactorAuthController',
      1 => 'disable',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.two_factor_disable',
    'prefix_href' => '',
    'slug' => '/2fa/disable',
    'prefix_slug' => '',
    'middlewares' =>
     [
    ],
    'permission' => null,
    'plugin' => 'two-factor-auth',
  ],
];
