<?php

declare(strict_types=1);

return array (
  'api.v1.get.security.sessions' => 
  array (
    'name' => 'api.v1.get.security.sessions',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'GET',
    ),
    'path' => '/api/v1/security/sessions',
    'callback' => 
    array (
      0 => 'App\\Plugins\\SecurityEnhancementsPlugin\\Controllers\\SecuritySessionController',
      1 => 'index',
    ),
    'authenticated' => true,
    'permission' => NULL,
    'plugin' => 'security_enhancements',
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
        2 => 422,
        3 => 401,
      ),
    ),
  ),
  'api.v1.delete.security.sessions.hash' => 
  array (
    'name' => 'api.v1.delete.security.sessions.hash',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'DELETE',
    ),
    'path' => '/api/v1/security/sessions/{hash}',
    'callback' => 
    array (
      0 => 'App\\Plugins\\SecurityEnhancementsPlugin\\Controllers\\SecuritySessionController',
      1 => 'revoke',
    ),
    'authenticated' => true,
    'permission' => NULL,
    'plugin' => 'security_enhancements',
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
        2 => 422,
        3 => 401,
      ),
    ),
  ),
);
