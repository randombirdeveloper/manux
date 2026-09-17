<?php

declare(strict_types=1);

use App\Http\Middlewares\ApiAuthMiddleware;

return [
    'api.v1.blog.autosave' => [
        'name' => 'api.v1.blog.autosave',
        'callback' => [
            'App\\Plugins\\BlogPlugin\\HTTP\\Controllers\\BlogApiController',
            'autoSave',
        ],
        'methods' => ['POST'],
        'slug' => '/api/v1/blog/autosave',
        'path' => '/api/v1/blog/autosave',
        'middlewares' => [ApiAuthMiddleware::class],
        'plugin' => 'blog',
        'authenticated' => true,
        'responses' => [
            'success' => [200],
            'errors' => [400, 401, 403, 404, 422],
        ],
    ],
    'api.v1.blog.preview' => [
        'name' => 'api.v1.blog.preview',
        'callback' => [
            'App\\Plugins\\BlogPlugin\\HTTP\\Controllers\\BlogApiController',
            'preview',
        ],
        'methods' => ['POST'],
        'slug' => '/api/v1/blog/preview',
        'path' => '/api/v1/blog/preview',
        'middlewares' => [ApiAuthMiddleware::class],
        'plugin' => 'blog',
        'authenticated' => true,
        'responses' => [
            'success' => [200],
            'errors' => [400, 401, 403, 404, 422],
        ],
    ],
    'api.v1.blog.media.upload' => [
        'name' => 'api.v1.blog.media.upload',
        'callback' => [
            'App\\Plugins\\BlogPlugin\\HTTP\\Controllers\\BlogApiController',
            'uploadMedia',
        ],
        'methods' => ['POST'],
        'slug' => '/api/v1/blog/media/upload',
        'path' => '/api/v1/blog/media/upload',
        'middlewares' => [ApiAuthMiddleware::class],
        'plugin' => 'blog',
        'authenticated' => true,
        'responses' => [
            'success' => [200],
            'errors' => [400, 401, 403, 404, 422],
        ],
    ],
    'api.v1.blog.comments.add' => [
        'name' => 'api.v1.blog.comments.add',
        'callback' => [
            'App\\Plugins\\BlogPlugin\\HTTP\\Controllers\\BlogApiController',
            'addComment',
        ],
        'methods' => ['POST'],
        'slug' => '/api/v1/blog/posts/{id}/comments',
        'path' => '/api/v1/blog/posts/{id}/comments',
        'middlewares' => [ApiAuthMiddleware::class],
        'plugin' => 'blog',
        'authenticated' => true,
        'responses' => [
            'success' => [200],
            'errors' => [400, 401, 403, 404, 422],
        ],
    ],
];
