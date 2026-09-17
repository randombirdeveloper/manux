<?php

declare(strict_types=1);

return array (
  'user.profile' => 
  array (
    'name' => 'user.profile',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Web\\UserWebController',
      1 => 'profile',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.user_profile',
    'prefix_href' => '',
    'slug' => '/u/{username}-{id}',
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
