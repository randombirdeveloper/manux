<?php

declare(strict_types=1);

return [
    'api.v1.mal.profile' => [
        'name' => 'api.v1.mal.profile',
        'scope' => 'api',
        'methods' => ['GET'],
        'path' => '/api/v1/mal/profile/{id}',
        'callback' => [
            'App\\Plugins\\MyAnimeListPlugin\\Controllers\\MalApiController',
            'show',
        ],
        'authenticated' => false,
        'permission' => null,
        'plugin' => 'my_anime_list',
        'responses' => [
            'success' => [200],
            'errors' => [400, 404, 422],
        ],
    ],
    'api.v1.mal.link' => [
        'name' => 'api.v1.mal.link',
        'scope' => 'api',
        'methods' => ['POST'],
        'path' => '/api/v1/mal/link',
        'callback' => [
            'App\\Plugins\\MyAnimeListPlugin\\Controllers\\MalApiController',
            'link',
        ],
        'authenticated' => true,
        'permission' => null,
        'plugin' => 'my_anime_list',
        'responses' => [
            'success' => [200],
            'errors' => [400, 401, 422],
        ],
    ],
    'api.v1.mal.sync' => [
        'name' => 'api.v1.mal.sync',
        'scope' => 'api',
        'methods' => ['POST'],
        'path' => '/api/v1/mal/sync',
        'callback' => [
            'App\\Plugins\\MyAnimeListPlugin\\Controllers\\MalApiController',
            'sync',
        ],
        'authenticated' => true,
        'permission' => null,
        'plugin' => 'my_anime_list',
        'responses' => [
            'success' => [200],
            'errors' => [400, 401, 422, 502],
        ],
    ],
];
