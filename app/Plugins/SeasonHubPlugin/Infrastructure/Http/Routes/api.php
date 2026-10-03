<?php

declare(strict_types=1);

use App\Http\Middlewares\ApiAuthMiddleware;
use App\Plugins\SeasonHubPlugin\Controllers\SeasonHubApiController;

return [
    'api.v1.season_hub.current' => [
        'name' => 'api.v1.season_hub.current',
        'callback' => [
            SeasonHubApiController::class,
            'current',
        ],
        'methods' => ['GET'],
        'slug' => '/api/v1/season-hub/current',
        'path' => '/api/v1/season-hub/current',
        'middlewares' => [],
        'plugin' => 'season_hub',
        'authenticated' => false,
        'responses' => [
            'success' => [200],
            'errors' => [400, 404, 422],
        ],
    ],
    'api.v1.season_hub.schedule' => [
        'name' => 'api.v1.season_hub.schedule',
        'callback' => [
            SeasonHubApiController::class,
            'schedule',
        ],
        'methods' => ['GET'],
        'slug' => '/api/v1/season-hub/schedule',
        'path' => '/api/v1/season-hub/schedule',
        'middlewares' => [],
        'plugin' => 'season_hub',
        'authenticated' => false,
        'responses' => [
            'success' => [200],
            'errors' => [400, 404, 422],
        ],
    ],
    'api.v1.season_hub.calendar_ics' => [
        'name' => 'api.v1.season_hub.calendar_ics',
        'callback' => [
            SeasonHubApiController::class,
            'calendarIcs',
        ],
        'methods' => ['GET'],
        'slug' => '/api/v1/season-hub/calendar.ics',
        'path' => '/api/v1/season-hub/calendar.ics',
        'middlewares' => [],
        'plugin' => 'season_hub',
        'authenticated' => false,
        'responses' => [
            'success' => [200],
            'errors' => [400, 404, 422],
        ],
    ],
    'api.v1.season_hub.watchlist.update' => [
        'name' => 'api.v1.season_hub.watchlist.update',
        'callback' => [
            SeasonHubApiController::class,
            'updateWatchlist',
        ],
        'methods' => ['POST'],
        'slug' => '/api/v1/season-hub/watchlist',
        'path' => '/api/v1/season-hub/watchlist',
        'middlewares' => [ApiAuthMiddleware::class],
        'plugin' => 'season_hub',
        'authenticated' => true,
        'responses' => [
            'success' => [200],
            'errors' => [400, 401, 403, 404, 422],
        ],
    ],
    'api.v1.season_hub.watchlist.get' => [
        'name' => 'api.v1.season_hub.watchlist.get',
        'callback' => [
            SeasonHubApiController::class,
            'getWatchlist',
        ],
        'methods' => ['GET'],
        'slug' => '/api/v1/season-hub/watchlist',
        'path' => '/api/v1/season-hub/watchlist',
        'middlewares' => [ApiAuthMiddleware::class],
        'plugin' => 'season_hub',
        'authenticated' => true,
        'responses' => [
            'success' => [200],
            'errors' => [400, 401, 403, 404, 422],
        ],
    ],
];
