<?php

declare(strict_types=1);

return  [
  'login' =>
   [
    'name' => 'login',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Web\\AuthWebController',
      1 => 'showLogin',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.login',
    'prefix_href' => '',
    'slug' => '/login',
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
  'login.post' =>
   [
    'name' => 'login.post',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Web\\AuthWebController',
      1 => 'login',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.login_post',
    'prefix_href' => '',
    'slug' => '/login',
    'prefix_slug' => '',
    'middlewares' =>
     [
    ],
    'permission' => null,
    'plugin' => null,
  ],
  'register' =>
   [
    'name' => 'register',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Web\\AuthWebController',
      1 => 'showRegister',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.register',
    'prefix_href' => '',
    'slug' => '/register',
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
  'register.post' =>
   [
    'name' => 'register.post',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Web\\AuthWebController',
      1 => 'register',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.register_post',
    'prefix_href' => '',
    'slug' => '/register',
    'prefix_slug' => '',
    'middlewares' =>
     [
    ],
    'permission' => null,
    'plugin' => null,
  ],
  'logout' =>
   [
    'name' => 'logout',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Web\\AuthWebController',
      1 => 'logout',
    ],
    'methods' =>
     [
      0 => 'GET',
      1 => 'POST',
    ],
    'href' => 'routes.logout',
    'prefix_href' => '',
    'slug' => '/logout',
    'prefix_slug' => '',
    'middlewares' =>
     [
    ],
    'permission' => null,
    'plugin' => null,
  ],
  'register.account' =>
   [
    'name' => 'register.account',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Web\\AuthWebController',
      1 => 'showRegisterAccount',
    ],
    'methods' =>
     [
      0 => 'GET',
      1 => 'POST',
    ],
    'href' => 'routes.register_account',
    'prefix_href' => '',
    'slug' => '/register/account',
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
  'register.security' =>
   [
    'name' => 'register.security',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Web\\AuthWebController',
      1 => 'showRegisterSecurity',
    ],
    'methods' =>
     [
      0 => 'GET',
      1 => 'POST',
    ],
    'href' => 'routes.register_security',
    'prefix_href' => '',
    'slug' => '/register/security',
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
];
