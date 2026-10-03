<?php

declare(strict_types=1);

use App\Http\Middlewares\ApiAuthMiddleware;
use App\Plugins\AiModeratorPlugin\Controllers\AiModeratorApiController;

return [
    'api.v1.moderation.ai.check' => [
        'name' => 'api.v1.moderation.ai.check',
        'callback' => [
            AiModeratorApiController::class,
            'check',
        ],
        'methods' => ['POST'],
        'slug' => '/api/v1/moderation/ai/check',
        'path' => '/api/v1/moderation/ai/check',
        'middlewares' => [],
        'plugin' => 'ai_moderator',
        'authenticated' => false,
        'responses' => [
            'success' => [200],
            'errors' => [400, 404, 422],
        ],
    ],
    'api.v1.moderation.ai.quarantine' => [
        'name' => 'api.v1.moderation.ai.quarantine',
        'callback' => [
            AiModeratorApiController::class,
            'quarantine',
        ],
        'methods' => ['GET'],
        'slug' => '/api/v1/moderation/ai/quarantine',
        'path' => '/api/v1/moderation/ai/quarantine',
        'middlewares' => [ApiAuthMiddleware::class],
        'plugin' => 'ai_moderator',
        'authenticated' => true,
        'responses' => [
            'success' => [200],
            'errors' => [400, 401, 403, 404, 422],
        ],
    ],
    'api.v1.moderation.ai.quarantine.resolve' => [
        'name' => 'api.v1.moderation.ai.quarantine.resolve',
        'callback' => [
            AiModeratorApiController::class,
            'resolveQuarantine',
        ],
        'methods' => ['POST'],
        'slug' => '/api/v1/moderation/ai/quarantine/resolve',
        'path' => '/api/v1/moderation/ai/quarantine/resolve',
        'middlewares' => [ApiAuthMiddleware::class],
        'plugin' => 'ai_moderator',
        'authenticated' => true,
        'responses' => [
            'success' => [200],
            'errors' => [400, 401, 403, 404, 422],
        ],
    ],
    'api.v1.moderation.ai.feedback' => [
        'name' => 'api.v1.moderation.ai.feedback',
        'callback' => [
            AiModeratorApiController::class,
            'feedback',
        ],
        'methods' => ['POST'],
        'slug' => '/api/v1/moderation/ai/feedback',
        'path' => '/api/v1/moderation/ai/feedback',
        'middlewares' => [ApiAuthMiddleware::class],
        'plugin' => 'ai_moderator',
        'authenticated' => true,
        'responses' => [
            'success' => [200],
            'errors' => [400, 401, 403, 404, 422],
        ],
    ],
];
