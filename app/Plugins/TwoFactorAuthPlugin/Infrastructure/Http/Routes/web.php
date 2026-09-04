<?php

declare(strict_types=1);

return array (
  '2fa.setup' => 
  array (
    'name' => '2fa.setup',
    'callback' => 
    array (
      0 => 'App\\Plugins\\TwoFactorAuthPlugin\\Controllers\\TwoFactorAuthController',
      1 => 'showSetup',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.two_factor_setup',
    'prefix_href' => '',
    'slug' => '/2fa/setup',
    'prefix_slug' => '',
    'middlewares' => 
    array (
    ),
    'permission' => NULL,
    'plugin' => 'two-factor-auth',
  ),
  '2fa.verify' => 
  array (
    'name' => '2fa.verify',
    'callback' => 
    array (
      0 => 'App\\Plugins\\TwoFactorAuthPlugin\\Controllers\\TwoFactorAuthController',
      1 => 'verifyAndEnable',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.two_factor_verify',
    'prefix_href' => '',
    'slug' => '/2fa/verify',
    'prefix_slug' => '',
    'middlewares' => 
    array (
    ),
    'permission' => NULL,
    'plugin' => 'two-factor-auth',
  ),
  '2fa.disable' => 
  array (
    'name' => '2fa.disable',
    'callback' => 
    array (
      0 => 'App\\Plugins\\TwoFactorAuthPlugin\\Controllers\\TwoFactorAuthController',
      1 => 'disable',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.two_factor_disable',
    'prefix_href' => '',
    'slug' => '/2fa/disable',
    'prefix_slug' => '',
    'middlewares' => 
    array (
    ),
    'permission' => NULL,
    'plugin' => 'two-factor-auth',
  ),
);
