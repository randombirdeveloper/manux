<?php

declare(strict_types=1);

return array (
  'admin.reputation_store' => 
  array (
    'name' => 'admin.reputation_store',
    'callback' => 
    array (
      0 => 'App\\Plugins\\ReputationStorePlugin\\Controllers\\AdminReputationStoreController',
      1 => 'index',
    ),
    'methods' => 
    array (
      0 => 'GET',
    ),
    'href' => 'routes.reputation_store',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/reputation-store',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => 'reputation_store',
  ),
  'admin.reputation_store.quests.create' => 
  array (
    'name' => 'admin.reputation_store.quests.create',
    'callback' => 
    array (
      0 => 'App\\Plugins\\ReputationStorePlugin\\Controllers\\AdminReputationStoreController',
      1 => 'createQuest',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.reputation_store_quests_create',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/reputation-store/quests',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => 'reputation_store',
  ),
  'admin.reputation_store.items.create' => 
  array (
    'name' => 'admin.reputation_store.items.create',
    'callback' => 
    array (
      0 => 'App\\Plugins\\ReputationStorePlugin\\Controllers\\AdminReputationStoreController',
      1 => 'createItem',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.reputation_store_items_create',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/reputation-store/items',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => 'reputation_store',
  ),
  'admin.reputation_store.toggle' => 
  array (
    'name' => 'admin.reputation_store.toggle',
    'callback' => 
    array (
      0 => 'App\\Plugins\\ReputationStorePlugin\\Controllers\\AdminReputationStoreController',
      1 => 'toggle',
    ),
    'methods' => 
    array (
      0 => 'POST',
    ),
    'href' => 'routes.reputation_store_toggle',
    'prefix_href' => 'routes.admin_prefix',
    'slug' => '/reputation-store/{resource}/{id}/toggle',
    'prefix_slug' => '/admin',
    'middlewares' => 
    array (
      0 => 'App\\Http\\Middlewares\\AdminAuthMiddleware',
    ),
    'permission' => 'system.settings',
    'plugin' => 'reputation_store',
  ),
);
