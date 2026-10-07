<?php

declare(strict_types=1);

return  [
  'shop.index' =>
   [
    'name' => 'shop.index',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Web\\ShopController',
      1 => 'index',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.shop',
    'prefix_href' => '',
    'slug' => '/shop',
    'prefix_slug' => '',
    'middlewares' =>
     [
    ],
    'permission' => null,
    'plugin' => null,
  ],
  'shop.purchase' =>
   [
    'name' => 'shop.purchase',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Web\\ShopController',
      1 => 'purchase',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.shop_purchase',
    'prefix_href' => '',
    'slug' => '/shop/purchase/{id}',
    'prefix_slug' => '',
    'middlewares' =>
     [
    ],
    'permission' => null,
    'plugin' => null,
  ],
  'leaderboard.index' =>
   [
    'name' => 'leaderboard.index',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Web\\LeaderboardController',
      1 => 'index',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.leaderboard',
    'prefix_href' => '',
    'slug' => '/leaderboard',
    'prefix_slug' => '',
    'middlewares' =>
     [
    ],
    'permission' => null,
    'plugin' => null,
  ],
];
