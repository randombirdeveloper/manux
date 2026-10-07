<?php

declare(strict_types=1);

return  [
  'api.v1.get.security.sessions' =>
   [
    'name' => 'api.v1.get.security.sessions',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'GET',
    ],
    'path' => '/api/v1/security/sessions',
    'callback' =>
     [
      0 => 'App\\Plugins\\SecurityEnhancementsPlugin\\Controllers\\SecuritySessionController',
      1 => 'index',
    ],
    'authenticated' => true,
    'permission' => null,
    'plugin' => 'security_enhancements',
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
        2 => 422,
        3 => 401,
      ],
    ],
  ],
  'api.v1.delete.security.sessions.hash' =>
   [
    'name' => 'api.v1.delete.security.sessions.hash',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'DELETE',
    ],
    'path' => '/api/v1/security/sessions/{hash}',
    'callback' =>
     [
      0 => 'App\\Plugins\\SecurityEnhancementsPlugin\\Controllers\\SecuritySessionController',
      1 => 'revoke',
    ],
    'authenticated' => true,
    'permission' => null,
    'plugin' => 'security_enhancements',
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
        2 => 422,
        3 => 401,
      ],
    ],
  ],
];
