<?php

declare(strict_types=1);

return  [
  'feed.index' =>

   [
    'name' => 'feed.index',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Web\\FeedController',
      1 => 'index',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.feed',
    'prefix_href' => '',
    'slug' => '/feed',
    'prefix_slug' => '',
    'middlewares' =>
     [
    ],
    'permission' => null,
    'plugin' => null,
  ],
  'feed.rss' =>
   [
    'name' => 'feed.rss',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Web\\FeedController',
      1 => 'rss',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.feed_rss',
    'prefix_href' => '',
    'slug' => '/feed/rss',
    'prefix_slug' => '',
    'middlewares' =>
     [
    ],
    'permission' => null,
    'plugin' => null,
  ],
  'feed.category' =>
   [
    'name' => 'feed.category',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Web\\FeedController',
      1 => 'category',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.feed_category',
    'prefix_href' => '',
    'slug' => '/feed/category/{slug}',
    'prefix_slug' => '',
    'middlewares' =>
     [
    ],
    'permission' => null,
    'plugin' => null,
  ],
  'feed.thread' =>
   [
    'name' => 'feed.thread',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Web\\FeedController',
      1 => 'thread',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.feed_thread',
    'prefix_href' => '',
    'slug' => '/feed/thread/{id}',
    'prefix_slug' => '',
    'middlewares' =>
     [
    ],
    'permission' => null,
    'plugin' => null,
  ],
  'seo.sitemap' =>
   [
    'name' => 'seo.sitemap',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Web\\SitemapWebController',
      1 => 'index',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.sitemap',
    'prefix_href' => '',
    'slug' => '/sitemap.xml',
    'prefix_slug' => '',
    'middlewares' =>
     [
    ],
    'permission' => null,
    'plugin' => null,
  ],
  'seo.robots' =>
   [
    'name' => 'seo.robots',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Web\\SitemapWebController',
      1 => 'robots',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.robots',
    'prefix_href' => '',
    'slug' => '/robots.txt',
    'prefix_slug' => '',
    'middlewares' =>
     [
    ],
    'permission' => null,
    'plugin' => null,
  ],
  'static.themes' =>
   [
    'name' => 'static.themes',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\AssetController',
      1 => 'theme',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.static_themes',
    'prefix_href' => '',
    'slug' => '/themes/{path:.*}',
    'prefix_slug' => '',
    'middlewares' =>
     [
    ],
    'permission' => null,
    'plugin' => null,
  ],
  'static.assets' =>
   [
    'name' => 'static.assets',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\AssetController',
      1 => 'public',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.static_assets',
    'prefix_href' => '',
    'slug' => '/assets/{path:.*}',
    'prefix_slug' => '',
    'middlewares' =>
     [
    ],
    'permission' => null,
    'plugin' => null,
  ],
  'admin.dashboard' =>
   [
    'name' => 'admin.dashboard',
    'callback' =>
     [
      0 => 'App\\Http\\Controllers\\Web\\AdminBuilderWebController',
      1 => 'dashboard',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.dashboard',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.admin_access',
    'plugin' => null,
  ],
];
