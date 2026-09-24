<?php

declare(strict_types=1);

use App\Application\Contracts\PrincipalAuthorizationInterface;
use App\Core\Container;
use App\Core\Routing\RouteRegistrar;
use App\Http\Router;

if (isset($router) && $router instanceof Router) {
    $routeContainer = Container::getInstance();
    $principalAuthorization = $routeContainer->has(PrincipalAuthorizationInterface::class)
        ? $routeContainer->get(PrincipalAuthorizationInterface::class)
        : null;

    $registrar = new RouteRegistrar($router, null, $principalAuthorization);
    $registrar->registerApiRoutes();

    $apiRoutes = [
        ['post', '/api/v1/telemetry/web-vitals', [\App\Http\Controllers\Api\V1\WebVitalsController::class, 'collect'], []],
        ['get', '/api/v1/topic-templates', [\App\Http\Controllers\Api\V1\TopicTemplateApiController::class, 'index'], []],
        ['get', '/api/v1/admin/moderation/reports', [\App\Http\Controllers\Api\V1\AdminModerationController::class, 'index'], [\App\Http\Middlewares\ApiAuthMiddleware::class]],
        ['get', '/api/v1/admin/moderation/reports/{id}', [\App\Http\Controllers\Api\V1\AdminModerationController::class, 'show'], [\App\Http\Middlewares\ApiAuthMiddleware::class]],
        ['post', '/api/v1/admin/moderation/reports/{id}/assign', [\App\Http\Controllers\Api\V1\AdminModerationController::class, 'assign'], [\App\Http\Middlewares\ApiAuthMiddleware::class]],
        ['post', '/api/v1/admin/moderation/reports/{id}/notes', [\App\Http\Controllers\Api\V1\AdminModerationController::class, 'addNote'], [\App\Http\Middlewares\ApiAuthMiddleware::class]],
        ['put', '/api/v1/admin/moderation/reports/{id}/status', [\App\Http\Controllers\Api\V1\AdminModerationController::class, 'updateStatus'], [\App\Http\Middlewares\ApiAuthMiddleware::class]],
        ['get', '/api/v1/feed/personal', [\App\Http\Controllers\Api\V1\PersonalFeedApiController::class, 'index'], []],
        ['get', '/api/v1/user/preferences', [\App\Http\Controllers\Api\V1\PersonalFeedApiController::class, 'getPreferences'], []],
        ['put', '/api/v1/user/preferences/feed-tab', [\App\Http\Controllers\Api\V1\PersonalFeedApiController::class, 'updateFeedTabPreference'], [\App\Http\Middlewares\ApiAuthMiddleware::class]],
        ['get', '/api/v1/collections', [\App\Http\Controllers\Api\V1\BookmarkCollectionApiController::class, 'index'], []],
        ['get', '/api/v1/bookmark-collections', [\App\Http\Controllers\Api\V1\BookmarkCollectionApiController::class, 'index'], []],
        ['post', '/api/v1/collections', [\App\Http\Controllers\Api\V1\BookmarkCollectionApiController::class, 'store'], [\App\Http\Middlewares\ApiAuthMiddleware::class]],
        ['post', '/api/v1/bookmark-collections', [\App\Http\Controllers\Api\V1\BookmarkCollectionApiController::class, 'store'], [\App\Http\Middlewares\ApiAuthMiddleware::class]],
        ['get', '/api/v1/collections/{id}', [\App\Http\Controllers\Api\V1\BookmarkCollectionApiController::class, 'show'], []],
        ['get', '/api/v1/bookmark-collections/{id}', [\App\Http\Controllers\Api\V1\BookmarkCollectionApiController::class, 'show'], []],
        ['put', '/api/v1/collections/{id}', [\App\Http\Controllers\Api\V1\BookmarkCollectionApiController::class, 'update'], [\App\Http\Middlewares\ApiAuthMiddleware::class]],
        ['put', '/api/v1/bookmark-collections/{id}', [\App\Http\Controllers\Api\V1\BookmarkCollectionApiController::class, 'update'], [\App\Http\Middlewares\ApiAuthMiddleware::class]],
        ['delete', '/api/v1/collections/{id}', [\App\Http\Controllers\Api\V1\BookmarkCollectionApiController::class, 'destroy'], [\App\Http\Middlewares\ApiAuthMiddleware::class]],
        ['delete', '/api/v1/bookmark-collections/{id}', [\App\Http\Controllers\Api\V1\BookmarkCollectionApiController::class, 'destroy'], [\App\Http\Middlewares\ApiAuthMiddleware::class]],
        ['post', '/api/v1/collections/{id}/items', [\App\Http\Controllers\Api\V1\BookmarkCollectionApiController::class, 'addItem'], [\App\Http\Middlewares\ApiAuthMiddleware::class]],
        ['post', '/api/v1/bookmark-collections/{id}/items', [\App\Http\Controllers\Api\V1\BookmarkCollectionApiController::class, 'addItem'], [\App\Http\Middlewares\ApiAuthMiddleware::class]],
        ['delete', '/api/v1/collections/{id}/items/{threadId}', [\App\Http\Controllers\Api\V1\BookmarkCollectionApiController::class, 'removeItem'], [\App\Http\Middlewares\ApiAuthMiddleware::class]],
        ['delete', '/api/v1/bookmark-collections/{id}/items/{threadId}', [\App\Http\Controllers\Api\V1\BookmarkCollectionApiController::class, 'removeItem'], [\App\Http\Middlewares\ApiAuthMiddleware::class]],
        ['get', '/api/v1/threads/{threadId}/notes', [\App\Http\Controllers\Api\V1\BookmarkCollectionApiController::class, 'getNote'], []],
        ['post', '/api/v1/threads/{threadId}/notes', [\App\Http\Controllers\Api\V1\BookmarkCollectionApiController::class, 'saveNote'], [\App\Http\Middlewares\ApiAuthMiddleware::class]],
        ['get', '/api/v1/saved-searches', [\App\Http\Controllers\Api\V1\SavedSearchApiController::class, 'index'], []],
        ['post', '/api/v1/saved-searches', [\App\Http\Controllers\Api\V1\SavedSearchApiController::class, 'store'], [\App\Http\Middlewares\ApiAuthMiddleware::class]],
        ['get', '/api/v1/saved-searches/{id}', [\App\Http\Controllers\Api\V1\SavedSearchApiController::class, 'show'], []],
        ['put', '/api/v1/saved-searches/{id}', [\App\Http\Controllers\Api\V1\SavedSearchApiController::class, 'update'], [\App\Http\Middlewares\ApiAuthMiddleware::class]],
        ['delete', '/api/v1/saved-searches/{id}', [\App\Http\Controllers\Api\V1\SavedSearchApiController::class, 'destroy'], [\App\Http\Middlewares\ApiAuthMiddleware::class]],
        ['get', '/api/v1/knowledge/guides', [\App\Http\Controllers\Api\V1\KnowledgeBaseApiController::class, 'index'], []],
        ['get', '/api/v1/knowledge/guides/{id}', [\App\Http\Controllers\Api\V1\KnowledgeBaseApiController::class, 'show'], []],
        ['post', '/api/v1/knowledge/propose', [\App\Http\Controllers\Api\V1\KnowledgeBaseApiController::class, 'propose'], [\App\Http\Middlewares\ApiAuthMiddleware::class]],
        ['get', '/api/v1/admin/knowledge/queue', [\App\Http\Controllers\Api\V1\KnowledgeBaseApiController::class, 'adminQueue'], [\App\Http\Middlewares\ApiAuthMiddleware::class]],
        ['post', '/api/v1/admin/knowledge/guides/{id}/review', [\App\Http\Controllers\Api\V1\KnowledgeBaseApiController::class, 'adminReview'], [\App\Http\Middlewares\ApiAuthMiddleware::class]],
        ['post', '/api/v1/auth/guest-nickname', [\App\Http\Controllers\Api\V1\AuthApiController::class, 'storeGuestNickname'], []],
        ['patch', '/api/v1/user/profile', [\App\Http\Controllers\Api\V1\UserProfileApiController::class, 'patchProfile'], [\App\Http\Middlewares\ApiAuthMiddleware::class]],
        ['put', '/api/v1/user/password', [\App\Http\Controllers\Api\V1\UserProfileApiController::class, 'updatePassword'], [\App\Http\Middlewares\ApiAuthMiddleware::class]],
        ['post', '/api/v1/user/email-change/request', [\App\Http\Controllers\Api\V1\UserProfileApiController::class, 'requestEmailChange'], [\App\Http\Middlewares\ApiAuthMiddleware::class]],
        ['post', '/api/v1/user/email-change/resend', [\App\Http\Controllers\Api\V1\UserProfileApiController::class, 'resendEmailChange'], [\App\Http\Middlewares\ApiAuthMiddleware::class]],
        ['post', '/api/v1/user/email-change/cancel', [\App\Http\Controllers\Api\V1\UserProfileApiController::class, 'cancelEmailChange'], [\App\Http\Middlewares\ApiAuthMiddleware::class]],
        ['delete', '/api/v1/user/avatar', [\App\Http\Controllers\Api\V1\UserProfileApiController::class, 'removeAvatar'], [\App\Http\Middlewares\ApiAuthMiddleware::class]],
        ['delete', '/api/v1/user/cover', [\App\Http\Controllers\Api\V1\UserProfileApiController::class, 'removeCover'], [\App\Http\Middlewares\ApiAuthMiddleware::class]],
        ['get', '/api/v1/maintenance/status', [\App\Http\Controllers\Api\V1\MaintenanceApiController::class, 'status'], []],
        ['post', '/api/v1/maintenance/bypass', [\App\Http\Controllers\Api\V1\MaintenanceApiController::class, 'bypass'], []],
    ];

    foreach ($apiRoutes as [$method, $uri, $action, $middlewares]) {
        if (method_exists($router, $method)) {
            $router->{$method}($uri, $action, $middlewares);
        }
    }
}
