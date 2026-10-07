<?php

declare(strict_types=1);

return  [
  'api.v1.newsletter.subscribe' =>
   [
    'name' => 'api.v1.newsletter.subscribe',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'POST',
    ],
    'path' => '/api/v1/newsletter/subscribe',
    'callback' =>
     [
      0 => 'App\\Plugins\\NewsletterPlugin\\Controllers\\NewsletterWebController',
      1 => 'subscribe',
    ],
    'authenticated' => false,
    'permission' => null,
    'plugin' => 'newsletter',
    'responses' =>
     [
      'success' =>
       [
        0 => 200,
      ],
      'errors' =>
       [
        0 => 400,
        1 => 404,
        2 => 500,
      ],
    ],
  ],
  'api.v1.newsletter.unsubscribe' =>
   [
    'name' => 'api.v1.newsletter.unsubscribe',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'POST',
    ],
    'path' => '/api/v1/newsletter/unsubscribe/{token}',
    'callback' =>
     [
      0 => 'App\\Plugins\\NewsletterPlugin\\Controllers\\NewsletterWebController',
      1 => 'unsubscribe',
    ],
    'authenticated' => false,
    'permission' => null,
    'plugin' => 'newsletter',
    'responses' =>
     [
      'success' =>
       [
        0 => 200,
      ],
      'errors' =>
       [
        0 => 400,
        1 => 404,
        2 => 500,
      ],
    ],
  ],
];
