<?php

declare(strict_types=1);

return [
    'api.v1.get.threads.offline' => [
        'name' => 'api.v1.get.threads.offline',
        'scope' => 'api',
        'methods' => ['GET'],
        'path' => '/api/v1/threads/{id}/offline',
        'callback' => [
            'App\\Plugins\\DataSaverPlugin\\Http\\Controllers\\OfflineThreadApiController',
            'export',
        ],
        'authenticated' => false,
        'permission' => null,
        'plugin' => 'data_saver',
        'responses' => [
            'success' => [200],
            'errors' => [400, 403, 404, 422],
        ],
    ],
];
