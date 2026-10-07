<?php

declare(strict_types=1);

return  [
  'api.v1.get.reputation_store' =>
   [
    'name' => 'api.v1.get.reputation_store',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'GET',
    ],
    'path' => '/api/v1/reputation-store',
    'callback' =>
     [
      0 => 'App\\Plugins\\ReputationStorePlugin\\Controllers\\ReputationStoreController',
      1 => 'index',
    ],
    'authenticated' => true,
    'permission' => null,
    'plugin' => 'reputation_store',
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
  'api.v1.post.reputation_store.purchase' =>
   [
    'name' => 'api.v1.post.reputation_store.purchase',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'POST',
    ],
    'path' => '/api/v1/reputation-store/items/{id}/purchase',
    'callback' =>
     [
      0 => 'App\\Plugins\\ReputationStorePlugin\\Controllers\\ReputationStoreController',
      1 => 'purchase',
    ],
    'authenticated' => true,
    'permission' => null,
    'plugin' => 'reputation_store',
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
  'api.v1.post.reputation.purchase' =>
   [
    'name' => 'api.v1.post.reputation.purchase',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'POST',
    ],
    'path' => '/api/v1/reputation/purchase',
    'callback' =>
     [
      0 => 'App\\Plugins\\ReputationStorePlugin\\Controllers\\ReputationStoreController',
      1 => 'directPurchase',
    ],
    'authenticated' => true,
    'permission' => null,
    'plugin' => 'reputation_store',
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
  'api.v1.get.reputation.balance' =>
   [
    'name' => 'api.v1.get.reputation.balance',
    'scope' => 'api',
    'methods' =>
     [
      0 => 'GET',
    ],
    'path' => '/api/v1/reputation/balance',
    'callback' =>
     [
      0 => 'App\\Plugins\\ReputationStorePlugin\\Controllers\\ReputationStoreController',
      1 => 'balance',
    ],
    'authenticated' => true,
    'permission' => null,
    'plugin' => 'reputation_store',
    'responses' =>
     [
      'success' =>
       [
        0 => 200,
      ],
      'errors' =>
       [
        0 => 401,
      ],
    ],
  ],
];
