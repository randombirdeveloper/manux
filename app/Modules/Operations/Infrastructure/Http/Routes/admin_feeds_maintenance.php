<?php

declare(strict_types=1);

return array (
  'graphql' => 
  array (
    'name' => 'graphql',
    'callback' => 
    array (
      0 => 'App\\GraphQL\\GraphQLController',
      1 => 'handle',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.graphql',
    'prefix_href' => '',
    'slug' => '/graphql',
    'prefix_slug' => '',
    'middlewares' => 
    array (
    ),
    'permission' => NULL,
    'plugin' => NULL,
  ),
  'feed.index' => 
  array (
    'name' => 'feed.index',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Web\\FeedController',
      1 => 'index',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.feed',
    'prefix_href' => '',
    'slug' => '/feed',
    'prefix_slug' => '',
    'middlewares' => 
    array (
    ),
    'permission' => NULL,
    'plugin' => NULL,
  ),
  'feed.category' => 
  array (
    'name' => 'feed.category',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Web\\FeedController',
      1 => 'category',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.feed_category',
    'prefix_href' => '',
    'slug' => '/feed/category/{slug}',
    'prefix_slug' => '',
    'middlewares' => 
    array (
    ),
    'permission' => NULL,
    'plugin' => NULL,
  ),
  'feed.thread' => 
  array (
    'name' => 'feed.thread',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Web\\FeedController',
      1 => 'thread',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.feed_thread',
    'prefix_href' => '',
    'slug' => '/feed/thread/{id}',
    'prefix_slug' => '',
    'middlewares' => 
    array (
    ),
    'permission' => NULL,
    'plugin' => NULL,
  ),
  'seo.sitemap' => 
  array (
    'name' => 'seo.sitemap',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Web\\SitemapWebController',
      1 => 'index',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.sitemap',
    'prefix_href' => '',
    'slug' => '/sitemap.xml',
    'prefix_slug' => '',
    'middlewares' => 
    array (
    ),
    'permission' => NULL,
    'plugin' => NULL,
  ),
  'seo.robots' => 
  array (
    'name' => 'seo.robots',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Web\\SitemapWebController',
      1 => 'robots',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.robots',
    'prefix_href' => '',
    'slug' => '/robots.txt',
    'prefix_slug' => '',
    'middlewares' => 
    array (
    ),
    'permission' => NULL,
    'plugin' => NULL,
  ),
  'static.themes' => 
  array (
    'name' => 'static.themes',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\AssetController',
      1 => 'theme',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.static_themes',
    'prefix_href' => '',
    'slug' => '/themes/{path:.*}',
    'prefix_slug' => '',
    'middlewares' => 
    array (
    ),
    'permission' => NULL,
    'plugin' => NULL,
  ),
  'static.assets' => 
  array (
    'name' => 'static.assets',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\AssetController',
      1 => 'public',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.static_assets',
    'prefix_href' => '',
    'slug' => '/assets/{path:.*}',
    'prefix_slug' => '',
    'middlewares' => 
    array (
    ),
    'permission' => NULL,
    'plugin' => NULL,
  ),
  'admin.dashboard' => 
  array (
    'name' => 'admin.dashboard',
    'callback' => 
    array (
      0 => 'App\\Http\\Controllers\\Web\\AdminBuilderWebController',
      1 => 'dashboard',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.dashboard',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.admin_access',
    'plugin' => NULL,
  ),
);
