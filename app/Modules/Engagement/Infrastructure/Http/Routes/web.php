<?php

declare(strict_types=1);

return array (
  'shop.index' => 
  array (
    'name' => 'shop.index',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Web\\ShopController',
      1 => 'index',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.shop',
    'prefix_href' => '',
    'slug' => '/shop',
    'prefix_slug' => '',
    'middlewares' => 
    array (
    ),
    'permission' => NULL,
    'plugin' => NULL,
  ),
  'shop.purchase' => 
  array (
    'name' => 'shop.purchase',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Web\\ShopController',
      1 => 'purchase',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.shop_purchase',
    'prefix_href' => '',
    'slug' => '/shop/purchase/{id}',
    'prefix_slug' => '',
    'middlewares' => 
    array (
    ),
    'permission' => NULL,
    'plugin' => NULL,
  ),
  'leaderboard.index' => 
  array (
    'name' => 'leaderboard.index',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Web\\LeaderboardController',
      1 => 'index',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.leaderboard',
    'prefix_href' => '',
    'slug' => '/leaderboard',
    'prefix_slug' => '',
    'middlewares' => 
    array (
    ),
    'permission' => NULL,
    'plugin' => NULL,
  ),
);
