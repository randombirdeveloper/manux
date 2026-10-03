<?php

declare(strict_types=1);

return array (
  'api.v1.newsletter.subscribe' =>
  array (
    'name' => 'api.v1.newsletter.subscribe',
    'scope' => 'api',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'path' => '/api/v1/newsletter/subscribe',
    'callback' =>
    array (
      0 => 'App\\Plugins\\NewsletterPlugin\\Controllers\\NewsletterWebController',
      1 => 'subscribe',
    ),
    'authenticated' => false,
    'permission' => NULL,
    'plugin' => 'newsletter',
    'responses' =>
    array (
      'success' =>
      array (
        0 => 200,
      ),
      'errors' =>
      array (
        0 => 400,
        1 => 404,
        2 => 500,
      ),
    ),
  ),
  'api.v1.newsletter.unsubscribe' =>
  array (
    'name' => 'api.v1.newsletter.unsubscribe',
    'scope' => 'api',
    'methods' =>
    array (
      0 => 'POST',
    ),
    'path' => '/api/v1/newsletter/unsubscribe/{token}',
    'callback' =>
    array (
      0 => 'App\\Plugins\\NewsletterPlugin\\Controllers\\NewsletterWebController',
      1 => 'unsubscribe',
    ),
    'authenticated' => false,
    'permission' => NULL,
    'plugin' => 'newsletter',
    'responses' =>
    array (
      'success' =>
      array (
        0 => 200,
      ),
      'errors' =>
      array (
        0 => 400,
        1 => 404,
        2 => 500,
      ),
    ),
  ),
);
