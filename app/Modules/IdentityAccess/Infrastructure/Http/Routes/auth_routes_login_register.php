<?php

declare(strict_types=1);

return array (
  'login' => 
  array (
    'name' => 'login',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Web\\AuthWebController',
      1 => 'showLogin',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.login',
    'prefix_href' => '',
    'slug' => '/login',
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
  'login.post' => 
  array (
    'name' => 'login.post',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Web\\AuthWebController',
      1 => 'login',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.login_post',
    'prefix_href' => '',
    'slug' => '/login',
    'prefix_slug' => '',
    'middlewares' => 
    array (
    ),
    'permission' => NULL,
    'plugin' => NULL,
  ),
  'register' => 
  array (
    'name' => 'register',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Web\\AuthWebController',
      1 => 'showRegister',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.register',
    'prefix_href' => '',
    'slug' => '/register',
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
  'register.post' => 
  array (
    'name' => 'register.post',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Web\\AuthWebController',
      1 => 'register',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.register_post',
    'prefix_href' => '',
    'slug' => '/register',
    'prefix_slug' => '',
    'middlewares' => 
    array (
    ),
    'permission' => NULL,
    'plugin' => NULL,
  ),
  'logout' => 
  array (
    'name' => 'logout',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Web\\AuthWebController',
      1 => 'logout',
    ),
    'methods' => 
    array (
      0 => 'GET',
      1 => 'POST',
    ),
    'href' => 'routes.logout',
    'prefix_href' => '',
    'slug' => '/logout',
    'prefix_slug' => '',
    'middlewares' => 
    array (
    ),
    'permission' => NULL,
    'plugin' => NULL,
  ),
  'register.account' => 
  array (
    'name' => 'register.account',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Web\\AuthWebController',
      1 => 'showRegisterAccount',
    ),
    'methods' => 
    array (
      0 => 'GET',
      1 => 'POST',
    ),
    'href' => 'routes.register_account',
    'prefix_href' => '',
    'slug' => '/register/account',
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
  'register.security' => 
  array (
    'name' => 'register.security',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Web\\AuthWebController',
      1 => 'showRegisterSecurity',
    ),
    'methods' => 
    array (
      0 => 'GET',
      1 => 'POST',
    ),
    'href' => 'routes.register_security',
    'prefix_href' => '',
    'slug' => '/register/security',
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
);
