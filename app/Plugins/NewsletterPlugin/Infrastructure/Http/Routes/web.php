<?php

declare(strict_types=1);

return array (
  'admin.newsletter' =>
  array (
    'name' => 'admin.newsletter',
    'callback' =>
    array (
      0 => 'App\\Plugins\\NewsletterPlugin\\Controllers\\AdminNewsletterController',
      1 => 'index',
    ),
    'methods' =>
    array (
      0 => 'GET',
    ),
    'href' => 'routes.newsletter',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/newsletter',
    'prefix_slug' => '/admin',
    'middlewares' =>
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => 'newsletter',
  ),
  'admin.newsletter.dispatch' =>
  array (
    'name' => 'admin.newsletter.dispatch',
    'callback' =>
    array (
      0 => 'App\\Plugins\\NewsletterPlugin\\Controllers\\AdminNewsletterController',
      1 => 'dispatch',
    ),
    'methods' =>
    array (
      0 => 'POST',
    ),
    'href' => 'routes.newsletter_dispatch',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/newsletter/dispatch',
    'prefix_slug' => '/admin',
    'middlewares' =>
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => 'newsletter',
  ),
);
