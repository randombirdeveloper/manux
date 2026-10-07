<?php

declare(strict_types=1);

return  [
  'admin.search.live' =>
   [
    'name' => 'admin.search.live',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminSearchController',
      1 => 'liveSearch',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.search_live',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/search/live',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'member.view',
    'plugin' => null,
  ],
  'admin.search' =>
   [
    'name' => 'admin.search',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminSearchController',
      1 => 'index',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.search',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/search',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.settings',
    'plugin' => null,
  ],
  'admin.search.reindex' =>
   [
    'name' => 'admin.search.reindex',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Admin\\AdminSearchController',
      1 => 'reindex',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.search_reindex',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/search/reindex',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.settings',
    'plugin' => null,
  ],
  'search.results' =>
   [
    'name' => 'search.results',
    'callback' =>
     [
      0 => 'App\\Modules\\Discovery\\Infrastructure\\Http\\Controllers\\SearchResultsController',
      1 => 'index',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.search',
    'prefix_href' => '',
    'slug' => '/search',
    'prefix_slug' => '',
    'middlewares' =>
     [
    ],
    'permission' => null,
    'plugin' => null,
    'navigation' =>
     [
      'search' => true,
    ],
  ],
  'discovery.index' =>
   [
    'name' => 'discovery.index',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Web\\DiscoveryWebController',
      1 => 'index',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.discovery',
    'prefix_href' => '',
    'slug' => '/discover',
    'prefix_slug' => '',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\GuestIdentityMiddleware:feed.discover.view',
    ],
    'permission' => null,
    'plugin' => null,
  ],
];
