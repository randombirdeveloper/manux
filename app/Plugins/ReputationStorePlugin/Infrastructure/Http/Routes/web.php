<?php

declare(strict_types=1);

return  [
  'admin.reputation_store' =>
   [
    'name' => 'admin.reputation_store',
    'callback' =>
     [
      0 => 'App\\Plugins\\ReputationStorePlugin\\Controllers\\AdminReputationStoreController',
      1 => 'index',
    ],
    'methods' =>
     [
      0 => 'GET',
    ],
    'href' => 'routes.reputation_store',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/reputation-store',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.settings',
    'plugin' => 'reputation_store',
  ],
  'admin.reputation_store.quests.create' =>
   [
    'name' => 'admin.reputation_store.quests.create',
    'callback' =>
     [
      0 => 'App\\Plugins\\ReputationStorePlugin\\Controllers\\AdminReputationStoreController',
      1 => 'createQuest',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.reputation_store_quests_create',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/reputation-store/quests',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.settings',
    'plugin' => 'reputation_store',
  ],
  'admin.reputation_store.items.create' =>
   [
    'name' => 'admin.reputation_store.items.create',
    'callback' =>
     [
      0 => 'App\\Plugins\\ReputationStorePlugin\\Controllers\\AdminReputationStoreController',
      1 => 'createItem',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.reputation_store_items_create',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/reputation-store/items',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.settings',
    'plugin' => 'reputation_store',
  ],
  'admin.reputation_store.toggle' =>
   [
    'name' => 'admin.reputation_store.toggle',
    'callback' =>
     [
      0 => 'App\\Plugins\\ReputationStorePlugin\\Controllers\\AdminReputationStoreController',
      1 => 'toggle',
    ],
    'methods' =>
     [
      0 => 'POST',
    ],
    'href' => 'routes.reputation_store_toggle',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/reputation-store/{resource}/{id}/toggle',
    'prefix_slug' => '/admin',
    'middlewares' =>
     [
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ],
    'permission' => 'system.settings',
    'plugin' => 'reputation_store',
  ],
];
