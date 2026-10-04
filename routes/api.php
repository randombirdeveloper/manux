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
        ['get', '/api/v1/knowledge/guides/{id}/steps', [\App\Http\Controllers\Api\V1\KnowledgeBaseApiController::class, 'steps'], []],
        ['post', '/api/v1/knowledge/guides/{id}/steps/{stepId}/complete', [\App\Http\Controllers\Api\V1\KnowledgeBaseApiController::class, 'completeStep'], [\App\Http\Middlewares\ApiAuthMiddleware::class]],
        ['post', '/api/v1/knowledge/propose', [\App\Http\Controllers\Api\V1\KnowledgeBaseApiController::class, 'propose'], [\App\Http\Middlewares\ApiAuthMiddleware::class]],
        ['get', '/api/v1/admin/knowledge/queue', [\App\Http\Controllers\Api\V1\KnowledgeBaseApiController::class, 'adminQueue'], [\App\Http\Middlewares\ApiAuthMiddleware::class]],
        ['post', '/api/v1/admin/knowledge/guides/{id}/review', [\App\Http\Controllers\Api\V1\KnowledgeBaseApiController::class, 'adminReview'], [\App\Http\Middlewares\ApiAuthMiddleware::class]],
        ['get', '/api/v1/me/home', [\App\Http\Controllers\Api\V1\ContinueHubApiController::class, 'index'], [\App\Http\Middlewares\ApiAuthMiddleware::class]],
        ['get', '/api/v1/me/onboarding', [\App\Http\Controllers\Api\V1\OnboardingApiController::class, 'index'], [\App\Http\Middlewares\ApiAuthMiddleware::class]],
        ['post', '/api/v1/me/onboarding/step', [\App\Http\Controllers\Api\V1\OnboardingApiController::class, 'saveStep'], [\App\Http\Middlewares\ApiAuthMiddleware::class]],
        ['post', '/api/v1/me/onboarding/skip', [\App\Http\Controllers\Api\V1\OnboardingApiController::class, 'skip'], [\App\Http\Middlewares\ApiAuthMiddleware::class]],
        ['get', '/api/v1/clubs', [\App\Http\Controllers\Api\V1\ClubApiController::class, 'index'], []],
        ['post', '/api/v1/clubs/propose', [\App\Http\Controllers\Api\V1\ClubApiController::class, 'propose'], [\App\Http\Middlewares\ApiAuthMiddleware::class]],
        ['post', '/api/v1/clubs/{id}/join', [\App\Http\Controllers\Api\V1\ClubApiController::class, 'join'], [\App\Http\Middlewares\ApiAuthMiddleware::class]],
        ['post', '/api/v1/clubs/{id}/leave', [\App\Http\Controllers\Api\V1\ClubApiController::class, 'leave'], [\App\Http\Middlewares\ApiAuthMiddleware::class]],
        ['post', '/api/v1/admin/clubs/{id}/review', [\App\Http\Controllers\Api\V1\ClubApiController::class, 'review'], [\App\Http\Middlewares\ApiAuthMiddleware::class]],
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
        ['post', '/api/v1/auth/passkey/register/options', [\App\Http\Controllers\Api\V1\PasskeyApiController::class, 'registerOptions'], [\App\Http\Middlewares\ApiAuthMiddleware::class]],
        ['post', '/api/v1/auth/passkey/register/verify', [\App\Http\Controllers\Api\V1\PasskeyApiController::class, 'registerVerify'], [\App\Http\Middlewares\ApiAuthMiddleware::class]],
        ['post', '/api/v1/auth/passkey/login/options', [\App\Http\Controllers\Api\V1\PasskeyApiController::class, 'loginOptions'], []],
        ['post', '/api/v1/auth/passkey/login/verify', [\App\Http\Controllers\Api\V1\PasskeyApiController::class, 'loginVerify'], []],
        ['get', '/api/v1/auth/passkeys', [\App\Http\Controllers\Api\V1\PasskeyApiController::class, 'listPasskeys'], [\App\Http\Middlewares\ApiAuthMiddleware::class]],
        ['delete', '/api/v1/auth/passkeys/{id}', [\App\Http\Controllers\Api\V1\PasskeyApiController::class, 'deletePasskey'], [\App\Http\Middlewares\ApiAuthMiddleware::class]],
        ['post', '/api/v1/moderation/appeals', [\App\Http\Controllers\Api\V1\ModerationAppealApiController::class, 'submit'], [\App\Http\Middlewares\ApiAuthMiddleware::class]],
        ['get', '/api/v1/moderation/appeals/my', [\App\Http\Controllers\Api\V1\ModerationAppealApiController::class, 'myAppeals'], [\App\Http\Middlewares\ApiAuthMiddleware::class]],
        ['get', '/api/v1/moderation/appeals/queue', [\App\Http\Controllers\Api\V1\ModerationAppealApiController::class, 'queue'], [\App\Http\Middlewares\ApiAuthMiddleware::class]],
        ['post', '/api/v1/moderation/appeals/{id}/review', [\App\Http\Controllers\Api\V1\ModerationAppealApiController::class, 'review'], [\App\Http\Middlewares\ApiAuthMiddleware::class]],
        ['post', '/api/v1/polls/{id}/ranked-vote', [\App\Http\Controllers\Api\V1\AdvancedPollApiController::class, 'rankedVote'], [\App\Http\Middlewares\ApiAuthMiddleware::class]],
        ['get', '/api/v1/polls/{id}/ranked-results', [\App\Http\Controllers\Api\V1\AdvancedPollApiController::class, 'rankedResults'], []],
        ['post', '/api/v1/polls/{id}/predict', [\App\Http\Controllers\Api\V1\AdvancedPollApiController::class, 'predict'], [\App\Http\Middlewares\ApiAuthMiddleware::class]],
        ['get', '/api/v1/polls/{id}/prediction-pool', [\App\Http\Controllers\Api\V1\AdvancedPollApiController::class, 'predictionPool'], []],
        ['post', '/api/v1/polls/{id}/resolve-prediction', [\App\Http\Controllers\Api\V1\AdvancedPollApiController::class, 'resolvePrediction'], [\App\Http\Middlewares\ApiAuthMiddleware::class]],
        ['get', '/api/v1/polls/{id}/bracket', [\App\Http\Controllers\Api\V1\AdvancedPollApiController::class, 'getBracket'], []],
        ['post', '/api/v1/polls/{id}/bracket', [\App\Http\Controllers\Api\V1\AdvancedPollApiController::class, 'createBracket'], [\App\Http\Middlewares\ApiAuthMiddleware::class]],
        ['post', '/api/v1/polls/bracket/{match_id}/vote', [\App\Http\Controllers\Api\V1\AdvancedPollApiController::class, 'voteBracket'], [\App\Http\Middlewares\ApiAuthMiddleware::class]],
        ['get', '/api/v1/communities', [\App\Http\Controllers\Api\V1\SubCommunityApiController::class, 'index'], []],
        ['get', '/api/v1/communities/leaderboard', [\App\Http\Controllers\Api\V1\SubCommunityApiController::class, 'leaderboard'], []],
        ['get', '/api/v1/communities/my', [\App\Http\Controllers\Api\V1\SubCommunityApiController::class, 'myCommunities'], [\App\Http\Middlewares\ApiAuthMiddleware::class]],
        ['get', '/api/v1/communities/{id}', [\App\Http\Controllers\Api\V1\SubCommunityApiController::class, 'show'], []],
        ['post', '/api/v1/communities', [\App\Http\Controllers\Api\V1\SubCommunityApiController::class, 'create'], [\App\Http\Middlewares\ApiAuthMiddleware::class]],
        ['post', '/api/v1/communities/{id}/join', [\App\Http\Controllers\Api\V1\SubCommunityApiController::class, 'join'], [\App\Http\Middlewares\ApiAuthMiddleware::class]],
        ['post', '/api/v1/communities/{id}/leave', [\App\Http\Controllers\Api\V1\SubCommunityApiController::class, 'leave'], [\App\Http\Middlewares\ApiAuthMiddleware::class]],
        ['post', '/api/v1/communities/{id}/role', [\App\Http\Controllers\Api\V1\SubCommunityApiController::class, 'updateRole'], [\App\Http\Middlewares\ApiAuthMiddleware::class]],
        ['post', '/api/v1/communities/{id}/reputation', [\App\Http\Controllers\Api\V1\SubCommunityApiController::class, 'awardReputation'], [\App\Http\Middlewares\ApiAuthMiddleware::class]],
        ['get', '/api/v1/watch-parties', [\App\Http\Controllers\Api\V1\WatchPartyApiController::class, 'index'], []],
        ['get', '/api/v1/watch-parties/{id}', [\App\Http\Controllers\Api\V1\WatchPartyApiController::class, 'show'], []],
        ['post', '/api/v1/watch-parties', [\App\Http\Controllers\Api\V1\WatchPartyApiController::class, 'create'], [\App\Http\Middlewares\ApiAuthMiddleware::class]],
        ['post', '/api/v1/watch-parties/{id}/join', [\App\Http\Controllers\Api\V1\WatchPartyApiController::class, 'join'], [\App\Http\Middlewares\ApiAuthMiddleware::class]],
        ['post', '/api/v1/watch-parties/{id}/leave', [\App\Http\Controllers\Api\V1\WatchPartyApiController::class, 'leave'], [\App\Http\Middlewares\ApiAuthMiddleware::class]],
        ['post', '/api/v1/watch-parties/{id}/sync', [\App\Http\Controllers\Api\V1\WatchPartyApiController::class, 'syncState'], [\App\Http\Middlewares\ApiAuthMiddleware::class]],
        ['post', '/api/v1/watch-parties/{id}/chat', [\App\Http\Controllers\Api\V1\WatchPartyApiController::class, 'chat'], [\App\Http\Middlewares\ApiAuthMiddleware::class]],
        ['get', '/api/v1/watch-parties/{id}/chat', [\App\Http\Controllers\Api\V1\WatchPartyApiController::class, 'getChat'], []],
        ['get', '/api/v1/lore/search', [\App\Http\Controllers\Api\V1\LoreApiController::class, 'search'], []],
        ['get', '/api/v1/lore/nodes/{id}', [\App\Http\Controllers\Api\V1\LoreApiController::class, 'showNode'], []],
        ['post', '/api/v1/lore/nodes', [\App\Http\Controllers\Api\V1\LoreApiController::class, 'createNode'], [\App\Http\Middlewares\ApiAuthMiddleware::class]],
        ['put', '/api/v1/lore/nodes/{id}', [\App\Http\Controllers\Api\V1\LoreApiController::class, 'updateNode'], [\App\Http\Middlewares\ApiAuthMiddleware::class]],
        ['post', '/api/v1/lore/relations', [\App\Http\Controllers\Api\V1\LoreApiController::class, 'createRelation'], [\App\Http\Middlewares\ApiAuthMiddleware::class]],
        ['get', '/api/v1/lore/nodes/{id}/revisions', [\App\Http\Controllers\Api\V1\LoreApiController::class, 'getRevisions'], []],
        ['post', '/api/v1/webhooks/inbound-reply', [\App\Http\Controllers\Api\V1\InboundReplyApiController::class, 'handle'], []],
        ['get', '/api/v1/profile/{id}/moderation-info', [\App\Http\Controllers\Api\V1\ProfileModerationApiController::class, 'info'], [\App\Http\Middlewares\ApiAuthMiddleware::class]],
        ['post', '/api/v1/profile/{id}/warn', [\App\Http\Controllers\Api\V1\ProfileModerationApiController::class, 'warn'], [\App\Http\Middlewares\ApiAuthMiddleware::class]],
        ['post', '/api/v1/profile/{id}/ban', [\App\Http\Controllers\Api\V1\ProfileModerationApiController::class, 'ban'], [\App\Http\Middlewares\ApiAuthMiddleware::class]],
        ['post', '/api/v1/profile/{id}/revoke-ban/{banId}', [\App\Http\Controllers\Api\V1\ProfileModerationApiController::class, 'revokeBan'], [\App\Http\Middlewares\ApiAuthMiddleware::class]],
        ['post', '/api/v1/profile/{id}/revoke-warning/{warningId}', [\App\Http\Controllers\Api\V1\ProfileModerationApiController::class, 'revokeWarning'], [\App\Http\Middlewares\ApiAuthMiddleware::class]],
        ['post', '/api/v1/profile/{id}/change-role', [\App\Http\Controllers\Api\V1\ProfileModerationApiController::class, 'changeRole'], [\App\Http\Middlewares\ApiAuthMiddleware::class]],
        ['get', '/api/v1/profile/roles', [\App\Http\Controllers\Api\V1\ProfileModerationApiController::class, 'roles'], [\App\Http\Middlewares\ApiAuthMiddleware::class]],
        ['get', '/api/health', [\App\Http\Controllers\Api\HealthCheckController::class, 'health'], []],
        ['get', '/api/liveness', [\App\Http\Controllers\Api\HealthCheckController::class, 'liveness'], []],
        ['get', '/api/readiness', [\App\Http\Controllers\Api\HealthCheckController::class, 'readiness'], []],
    ];

    foreach ($apiRoutes as [$method, $uri, $action, $middlewares]) {
        if (method_exists($router, $method)) {
            $router->{$method}($uri, $action, $middlewares);
        }
    }
}
