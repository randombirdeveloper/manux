<?php

declare(strict_types=1);

return  [
  'user.profile' =>
   [
    'name' => 'user.profile',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Web\\UserWebController',
      1 => 'profile',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.user_profile',
    'prefix_href' => '',
    'slug' => '/u/{username}-{id}',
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
