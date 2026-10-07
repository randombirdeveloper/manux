<?php

declare(strict_types=1);

return  [
  'admin.newsletter' =>
   [
    'name' => 'admin.newsletter',
    'callback' =>
     [
      0 => 'App\\Plugins\\NewsletterPlugin\\Controllers\\AdminNewsletterController',
      1 => 'index',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.newsletter',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/newsletter',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.settings',
    'plugin' => 'newsletter',
  ],
  'admin.newsletter.dispatch' =>
   [
    'name' => 'admin.newsletter.dispatch',
    'callback' =>
     [
      0 => 'App\\Plugins\\NewsletterPlugin\\Controllers\\AdminNewsletterController',
      1 => 'dispatch',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.newsletter_dispatch',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/newsletter/dispatch',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.settings',
    'plugin' => 'newsletter',
  ],
];
