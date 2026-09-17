<?php

declare(strict_types=1);

use App\Http\Middlewares\ApiAuthMiddleware;
use App\Plugins\MediaLibraryPlugin\HTTP\Controllers\Api\CollectionApiController;

return [
    'api.v1.collections.index' => [
        'name' => 'api.v1.collections.index',
        'callback' => [CollectionApiController::class, 'index'],
        'methods' => ['GET'],
        'slug' => '/api/v1/collections',
        'path' => '/api/v1/collections',
        'middlewares' => [],
        'plugin' => 'media-library',
        'authenticated' => false,
        'responses' => [
            'success' => [200],
            'errors' => [400, 404, 422],
        ],
    ],
    'api.v1.collections.user' => [
        'name' => 'api.v1.collections.user',
        'callback' => [CollectionApiController::class, 'userCollections'],
        'methods' => ['GET'],
        'slug' => '/api/v1/collections/users/{userId}',
        'path' => '/api/v1/collections/users/{userId}',
        'middlewares' => [],
        'plugin' => 'media-library',
        'authenticated' => false,
        'responses' => [
            'success' => [200],
            'errors' => [400, 404, 422],
        ],
    ],
    'api.v1.collections.show' => [
        'name' => 'api.v1.collections.show',
        'callback' => [CollectionApiController::class, 'show'],
        'methods' => ['GET'],
        'slug' => '/api/v1/collections/{id}',
        'path' => '/api/v1/collections/{id}',
        'middlewares' => [],
        'plugin' => 'media-library',
        'authenticated' => false,
        'responses' => [
            'success' => [200],
            'errors' => [400, 404, 422],
        ],
    ],
    'api.v1.collections.create' => [
        'name' => 'api.v1.collections.create',
        'callback' => [CollectionApiController::class, 'create'],
        'methods' => ['POST'],
        'slug' => '/api/v1/collections',
        'path' => '/api/v1/collections',
        'middlewares' => [ApiAuthMiddleware::class],
        'plugin' => 'media-library',
        'authenticated' => true,
        'responses' => [
            'success' => [200],
            'errors' => [400, 401, 403, 404, 422],
        ],
    ],
    'api.v1.collections.update' => [
        'name' => 'api.v1.collections.update',
        'callback' => [CollectionApiController::class, 'update'],
        'methods' => ['PUT'],
        'slug' => '/api/v1/collections/{id}',
        'path' => '/api/v1/collections/{id}',
        'middlewares' => [ApiAuthMiddleware::class],
        'plugin' => 'media-library',
        'authenticated' => true,
        'responses' => [
            'success' => [200],
            'errors' => [400, 401, 403, 404, 422],
        ],
    ],
    'api.v1.collections.delete' => [
        'name' => 'api.v1.collections.delete',
        'callback' => [CollectionApiController::class, 'delete'],
        'methods' => ['DELETE'],
        'slug' => '/api/v1/collections/{id}',
        'path' => '/api/v1/collections/{id}',
        'middlewares' => [ApiAuthMiddleware::class],
        'plugin' => 'media-library',
        'authenticated' => true,
        'responses' => [
            'success' => [200],
            'errors' => [400, 401, 403, 404, 422],
        ],
    ],
    'api.v1.collections.add_item' => [
        'name' => 'api.v1.collections.add_item',
        'callback' => [CollectionApiController::class, 'addItem'],
        'methods' => ['POST'],
        'slug' => '/api/v1/collections/{id}/items',
        'path' => '/api/v1/collections/{id}/items',
        'middlewares' => [ApiAuthMiddleware::class],
        'plugin' => 'media-library',
        'authenticated' => true,
        'responses' => [
            'success' => [200],
            'errors' => [400, 401, 403, 404, 422],
        ],
    ],
    'api.v1.collections.remove_item' => [
        'name' => 'api.v1.collections.remove_item',
        'callback' => [CollectionApiController::class, 'removeItem'],
        'methods' => ['DELETE'],
        'slug' => '/api/v1/collections/{id}/items/{mediaItemId}',
        'path' => '/api/v1/collections/{id}/items/{mediaItemId}',
        'middlewares' => [ApiAuthMiddleware::class],
        'plugin' => 'media-library',
        'authenticated' => true,
        'responses' => [
            'success' => [200],
            'errors' => [400, 401, 403, 404, 422],
        ],
    ],
    'api.v1.collections.reorder' => [
        'name' => 'api.v1.collections.reorder',
        'callback' => [CollectionApiController::class, 'reorder'],
        'methods' => ['PUT'],
        'slug' => '/api/v1/collections/{id}/items/reorder',
        'path' => '/api/v1/collections/{id}/items/reorder',
        'middlewares' => [ApiAuthMiddleware::class],
        'plugin' => 'media-library',
        'authenticated' => true,
        'responses' => [
            'success' => [200],
            'errors' => [400, 401, 403, 404, 422],
        ],
    ],
    'api.v1.collections.duplicate' => [
        'name' => 'api.v1.collections.duplicate',
        'callback' => [CollectionApiController::class, 'duplicate'],
        'methods' => ['POST'],
        'slug' => '/api/v1/collections/{id}/duplicate',
        'path' => '/api/v1/collections/{id}/duplicate',
        'middlewares' => [ApiAuthMiddleware::class],
        'plugin' => 'media-library',
        'authenticated' => true,
        'responses' => [
            'success' => [200],
            'errors' => [400, 401, 403, 404, 422],
        ],
    ],
];
