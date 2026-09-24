<?php

declare(strict_types=1);

return [
    'admin.mal' => [
        'name' => 'admin.mal',
        'callback' => [
            'App\\Plugins\\MyAnimeListPlugin\\Controllers\\AdminMalController',
            'index',
        ],
        'methods' => ['GET'],
        'href' => 'routes.mal',
        'prefix_href' => 'routes.admin_prefix',
        'slug' => '/plugins/mal',
        'prefix_slug' => '/admin',
        'middlewares' => [
            'App\\Http\\Middlewares\\AdminAuthMiddleware',
        ],
        'permission' => 'system.settings',
        'plugin' => 'my_anime_list',
    ],
    'admin.mal.update' => [
        'name' => 'admin.mal.update',
        'callback' => [
            'App\\Plugins\\MyAnimeListPlugin\\Controllers\\AdminMalController',
            'update',
        ],
        'methods' => ['POST'],
        'href' => 'routes.mal',
        'prefix_href' => 'routes.admin_prefix',
        'slug' => '/plugins/mal',
        'prefix_slug' => '/admin',
        'middlewares' => [
            'App\\Http\\Middlewares\\AdminAuthMiddleware',
        ],
        'permission' => 'system.settings',
        'plugin' => 'my_anime_list',
    ],
];
