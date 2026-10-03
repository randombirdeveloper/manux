<?php

declare(strict_types=1);

return array (
  'admin.search.live' =>
  array (
    'name' => 'admin.search.live',
    'callback' =>
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminSearchController',
      1 => 'liveSearch',
    ),
    'methods' =>
    array (
      0 => 'GET',
    ),
    'href' => 'routes.search_live',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/search/live',
    'prefix_slug' => '/admin',
    'middlewares' =>
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'member.view',
    'plugin' => NULL,
  ),
  'admin.search' =>
  array (
    'name' => 'admin.search',
    'callback' =>
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminSearchController',
      1 => 'index',
    ),
    'methods' =>
    array (
      0 => 'GET',
    ),
    'href' => 'routes.search',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/search',
    'prefix_slug' => '/admin',
    'middlewares' =>
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => NULL,
  ),
  'admin.search.reindex' =>
  array (
    'name' => 'admin.search.reindex',
    'callback' =>
    array (
      0 => 'App\\Http\\Controllers\\Admin\\AdminSearchController',
      1 => 'reindex',
    ),
    'methods' =>
    array (
      0 => 'POST',
    ),
    'href' => 'routes.search_reindex',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/search/reindex',
    'prefix_slug' => '/admin',
    'middlewares' =>
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => NULL,
  ),
  'search.results' =>
  array (
    'name' => 'search.results',
    'callback' =>
    array (
      0 => 'App\\Modules\\Discovery\\Infrastructure\\Http\\Controllers\\SearchResultsController',
      1 => 'index',
    ),
    'methods' =>
    array (
      0 => 'GET',
    ),
    'href' => 'routes.search',
    'prefix_href' => '',
    'slug' => '/search',
    'prefix_slug' => '',
    'middlewares' =>
    array (
    ),
    'permission' => NULL,
    'plugin' => NULL,
    'navigation' =>
    array (
      'search' => true,
    ),
  ),
  'discovery.index' =>
  array (
    'name' => 'discovery.index',
    'callback' =>
    array (
      0 => 'App\\Http\\Controllers\\Web\\DiscoveryWebController',
      1 => 'index',
    ),
    'methods' =>
    array (
      0 => 'GET',
    ),
    'href' => 'routes.discovery',
    'prefix_href' => '',
    'slug' => '/discover',
    'prefix_slug' => '',
    'middlewares' =>
    array (
      0 => 'App\\Http\\Middlewares\\GuestIdentityMiddleware:feed.discover.view',
    ),
    'permission' => NULL,
    'plugin' => NULL,
  ),
);
