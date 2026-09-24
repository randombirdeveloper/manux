<?php

declare(strict_types=1);

return [
    'api.v1.decorations.frames' => [
        'name' => 'api.v1.decorations.frames',
        'scope' => 'api',
        'methods' => ['GET'],
        'path' => '/api/v1/decorations/frames',
        'callback' => [
            'App\\Plugins\\ProfileDecorationPlugin\\Controllers\\ProfileDecorationApiController',
            'availableFrames',
        ],
        'authenticated' => false,
        'permission' => null,
        'plugin' => 'profile_decoration',
        'responses' => [
            'success' => [200],
            'errors' => [400],
        ],
    ],
    'api.v1.decorations.equip_frame' => [
        'name' => 'api.v1.decorations.equip_frame',
        'scope' => 'api',
        'methods' => ['POST'],
        'path' => '/api/v1/decorations/equip-frame',
        'callback' => [
            'App\\Plugins\\ProfileDecorationPlugin\\Controllers\\ProfileDecorationApiController',
            'equipFrame',
        ],
        'authenticated' => true,
        'permission' => null,
        'plugin' => 'profile_decoration',
        'responses' => [
            'success' => [200],
            'errors' => [400, 401, 403, 422],
        ],
    ],
    'api.v1.decorations.banner' => [
        'name' => 'api.v1.decorations.banner',
        'scope' => 'api',
        'methods' => ['POST'],
        'path' => '/api/v1/decorations/banner',
        'callback' => [
            'App\\Plugins\\ProfileDecorationPlugin\\Controllers\\ProfileDecorationApiController',
            'setBanner',
        ],
        'authenticated' => true,
        'permission' => null,
        'plugin' => 'profile_decoration',
        'responses' => [
            'success' => [200],
            'errors' => [400, 401, 403, 422],
        ],
    ],
];
