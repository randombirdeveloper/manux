<?php

declare(strict_types=1);

return array (
  'api.v1.get.reputation_store' => 
  array (
    'name' => 'api.v1.get.reputation_store',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'GET',
    ),
    'path' => '/api/v1/reputation-store',
    'callback' => 
    array (
      0 => 'App\\Plugins\\ReputationStorePlugin\\Controllers\\ReputationStoreController',
      1 => 'index',
    ),
    'authenticated' => true,
    'permission' => NULL,
    'plugin' => 'reputation_store',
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
  'api.v1.post.reputation_store.purchase' => 
  array (
    'name' => 'api.v1.post.reputation_store.purchase',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'POST',
    ),
    'path' => '/api/v1/reputation-store/items/{id}/purchase',
    'callback' => 
    array (
      0 => 'App\\Plugins\\ReputationStorePlugin\\Controllers\\ReputationStoreController',
      1 => 'purchase',
    ),
    'authenticated' => true,
    'permission' => NULL,
    'plugin' => 'reputation_store',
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
  'api.v1.post.reputation.purchase' => 
  array (
    'name' => 'api.v1.post.reputation.purchase',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'POST',
    ),
    'path' => '/api/v1/reputation/purchase',
    'callback' => 
    array (
      0 => 'App\\Plugins\\ReputationStorePlugin\\Controllers\\ReputationStoreController',
      1 => 'directPurchase',
    ),
    'authenticated' => true,
    'permission' => NULL,
    'plugin' => 'reputation_store',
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
  'api.v1.get.reputation.balance' => 
  array (
    'name' => 'api.v1.get.reputation.balance',
    'scope' => 'api',
    'methods' => 
    array (
      0 => 'GET',
    ),
    'path' => '/api/v1/reputation/balance',
    'callback' => 
    array (
      0 => 'App\\Plugins\\ReputationStorePlugin\\Controllers\\ReputationStoreController',
      1 => 'balance',
    ),
    'authenticated' => true,
    'permission' => NULL,
    'plugin' => 'reputation_store',
    'responses' => 
    array (
      'success' => 
      array (
        0 => 200,
      ),
      'errors' => 
      array (
        0 => 401,
      ),
    ),
  ),
);
