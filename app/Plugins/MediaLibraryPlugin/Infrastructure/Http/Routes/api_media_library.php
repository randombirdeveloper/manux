<?php

declare(strict_types=1);

use App\Http\Middlewares\ApiAuthMiddleware;
use App\Plugins\MediaLibraryPlugin\HTTP\Controllers\Api\LibraryApiController;
use App\Plugins\MediaLibraryPlugin\HTTP\Controllers\Api\MediaCatalogApiController;

return [
    'api.v1.media.search' => [
        'name' => 'api.v1.media.search',
        'callback' => [MediaCatalogApiController::class, 'search'],
        'methods' => ['GET'],
        'slug' => '/api/v1/media/search',
        'path' => '/api/v1/media/search',
        'middlewares' => [],
        'plugin' => 'media-library',
        'authenticated' => false,
        'responses' => [
            'success' => [200],
            'errors' => [400, 404, 422],
        ],
    ],
    'api.v1.media.import' => [
        'name' => 'api.v1.media.import',
        'callback' => [MediaCatalogApiController::class, 'import'],
        'methods' => ['POST'],
        'slug' => '/api/v1/media/import',
        'path' => '/api/v1/media/import',
        'middlewares' => [ApiAuthMiddleware::class],
        'plugin' => 'media-library',
        'authenticated' => true,
        'responses' => [
            'success' => [200],
            'errors' => [400, 401, 403, 404, 422],
        ],
    ],
    'api.v1.media.details' => [
        'name' => 'api.v1.media.details',
        'callback' => [MediaCatalogApiController::class, 'details'],
        'methods' => ['GET'],
        'slug' => '/api/v1/media/{id}',
        'path' => '/api/v1/media/{id}',
        'middlewares' => [],
        'plugin' => 'media-library',
        'authenticated' => false,
        'responses' => [
            'success' => [200],
            'errors' => [400, 404, 422],
        ],
    ],
    'api.v1.library.index' => [
        'name' => 'api.v1.library.index',
        'callback' => [LibraryApiController::class, 'index'],
        'methods' => ['GET'],
        'slug' => '/api/v1/library',
        'path' => '/api/v1/library',
        'middlewares' => [ApiAuthMiddleware::class],
        'plugin' => 'media-library',
        'authenticated' => true,
        'responses' => [
            'success' => [200],
            'errors' => [400, 401, 403, 404, 422],
        ],
    ],
    'api.v1.library.user' => [
        'name' => 'api.v1.library.user',
        'callback' => [LibraryApiController::class, 'userLibrary'],
        'methods' => ['GET'],
        'slug' => '/api/v1/library/users/{userId}',
        'path' => '/api/v1/library/users/{userId}',
        'middlewares' => [],
        'plugin' => 'media-library',
        'authenticated' => false,
        'responses' => [
            'success' => [200],
            'errors' => [400, 404, 422],
        ],
    ],
    'api.v1.library.add' => [
        'name' => 'api.v1.library.add',
        'callback' => [LibraryApiController::class, 'add'],
        'methods' => ['POST'],
        'slug' => '/api/v1/library',
        'path' => '/api/v1/library',
        'middlewares' => [ApiAuthMiddleware::class],
        'plugin' => 'media-library',
        'authenticated' => true,
        'responses' => [
            'success' => [200],
            'errors' => [400, 401, 403, 404, 422],
        ],
    ],
    'api.v1.library.update' => [
        'name' => 'api.v1.library.update',
        'callback' => [LibraryApiController::class, 'update'],
        'methods' => ['PUT', 'POST'],
        'slug' => '/api/v1/library/{id}',
        'path' => '/api/v1/library/{id}',
        'middlewares' => [ApiAuthMiddleware::class],
        'plugin' => 'media-library',
        'authenticated' => true,
        'responses' => [
            'success' => [200],
            'errors' => [400, 401, 403, 404, 422],
        ],
    ],
    'api.v1.library.delete' => [
        'name' => 'api.v1.library.delete',
        'callback' => [LibraryApiController::class, 'delete'],
        'methods' => ['DELETE'],
        'slug' => '/api/v1/library/{id}',
        'path' => '/api/v1/library/{id}',
        'middlewares' => [ApiAuthMiddleware::class],
        'plugin' => 'media-library',
        'authenticated' => true,
        'responses' => [
            'success' => [200],
            'errors' => [400, 401, 403, 404, 422],
        ],
    ],
    'api.v1.library.stats' => [
        'name' => 'api.v1.library.stats',
        'callback' => [LibraryApiController::class, 'stats'],
        'methods' => ['GET'],
        'slug' => '/api/v1/library/stats',
        'path' => '/api/v1/library/stats',
        'middlewares' => [],
        'plugin' => 'media-library',
        'authenticated' => false,
        'responses' => [
            'success' => [200],
            'errors' => [400, 404, 422],
        ],
    ],
];
