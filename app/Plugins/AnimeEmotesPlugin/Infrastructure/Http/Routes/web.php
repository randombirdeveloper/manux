<?php

declare(strict_types=1);

$controller = 'App\\Plugins\\AnimeEmotesPlugin\\Controllers\\AdminAnimeEmotesController';
$middleware = ['App\\Http\\Middlewares\\AdminAuthMiddleware'];

return [
    'admin.anime_emotes.index' => ['name' => 'admin.anime_emotes.index', 'callback' => [$controller, 'index'], 'methods' => ['GET'], 'slug' => '/admin/anime-emotes', 'middlewares' => $middleware, 'permission' => 'plugin.manage'],
    'admin.anime_emotes.create' => ['name' => 'admin.anime_emotes.create', 'callback' => [$controller, 'create'], 'methods' => ['GET'], 'slug' => '/admin/anime-emotes/create', 'middlewares' => $middleware, 'permission' => 'plugin.manage'],
    'admin.anime_emotes.store' => ['name' => 'admin.anime_emotes.store', 'callback' => [$controller, 'store'], 'methods' => ['POST'], 'slug' => '/admin/anime-emotes/store', 'middlewares' => $middleware, 'permission' => 'plugin.manage'],
    'admin.anime_emotes.edit' => ['name' => 'admin.anime_emotes.edit', 'callback' => [$controller, 'edit'], 'methods' => ['GET'], 'slug' => '/admin/anime-emotes/edit/{id}', 'middlewares' => $middleware, 'permission' => 'plugin.manage'],
    'admin.anime_emotes.update' => ['name' => 'admin.anime_emotes.update', 'callback' => [$controller, 'update'], 'methods' => ['POST'], 'slug' => '/admin/anime-emotes/update/{id}', 'middlewares' => $middleware, 'permission' => 'plugin.manage'],
    'admin.anime_emotes.delete' => ['name' => 'admin.anime_emotes.delete', 'callback' => [$controller, 'destroy'], 'methods' => ['DELETE'], 'slug' => '/admin/anime-emotes/delete/{id}', 'middlewares' => $middleware, 'permission' => 'plugin.manage'],
    'admin.anime_emotes.categories' => ['name' => 'admin.anime_emotes.categories', 'callback' => [$controller, 'categories'], 'methods' => ['GET'], 'slug' => '/admin/anime-emotes/categories', 'middlewares' => $middleware, 'permission' => 'plugin.manage'],
    'admin.anime_emotes.categories.store' => ['name' => 'admin.anime_emotes.categories.store', 'callback' => [$controller, 'storeCategory'], 'methods' => ['POST'], 'slug' => '/admin/anime-emotes/categories/store', 'middlewares' => $middleware, 'permission' => 'plugin.manage'],
    'admin.anime_emotes.categories.delete' => ['name' => 'admin.anime_emotes.categories.delete', 'callback' => [$controller, 'destroyCategory'], 'methods' => ['DELETE'], 'slug' => '/admin/anime-emotes/categories/delete/{id}', 'middlewares' => $middleware, 'permission' => 'plugin.manage'],
    'admin.anime_emotes.reorder' => ['name' => 'admin.anime_emotes.reorder', 'callback' => [$controller, 'reorder'], 'methods' => ['POST'], 'slug' => '/admin/anime-emotes/reorder', 'middlewares' => $middleware, 'permission' => 'plugin.manage'],
];
