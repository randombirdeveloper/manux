<?php

declare(strict_types=1);

use App\Plugins\PwaPlugin\Controllers\PwaApiController;

return [
    'api.v1.pwa.cache_manifest' => [
        'name' => 'api.v1.pwa.cache_manifest',
        'callback' => [
            PwaApiController::class,
            'cacheManifest',
        ],
        'methods' => ['GET'],
        'slug' => '/api/v1/pwa/cache-manifest',
        'path' => '/api/v1/pwa/cache-manifest',
        'middlewares' => [],
        'plugin' => 'pwa',
        'authenticated' => false,
        'responses' => [
            'success' => [200],
            'errors' => [400, 404, 422],
        ],
    ],
    'api.v1.pwa.sync' => [
        'name' => 'api.v1.pwa.sync',
        'callback' => [
            PwaApiController::class,
            'sync',
        ],
        'methods' => ['POST'],
        'slug' => '/api/v1/pwa/sync',
        'path' => '/api/v1/pwa/sync',
        'middlewares' => [],
        'plugin' => 'pwa',
        'authenticated' => false,
        'responses' => [
            'success' => [200],
            'errors' => [400, 404, 422],
        ],
    ],
    'api.v1.pwa.storage_stats' => [
        'name' => 'api.v1.pwa.storage_stats',
        'callback' => [
            PwaApiController::class,
            'storageStats',
        ],
        'methods' => ['GET'],
        'slug' => '/api/v1/pwa/storage-stats',
        'path' => '/api/v1/pwa/storage-stats',
        'middlewares' => [],
        'plugin' => 'pwa',
        'authenticated' => false,
        'responses' => [
            'success' => [200],
            'errors' => [400, 404, 422],
        ],
    ],
];
