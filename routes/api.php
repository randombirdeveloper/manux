<?php

declare(strict_types=1);

use App\Http\Router;
use App\Http\Controllers\Api\V1\AuthApiController;
use App\Http\Controllers\Api\V1\CategoryApiController;
use App\Http\Controllers\Api\V1\ThreadApiController;
use App\Http\Controllers\Api\V1\PostApiController;
use App\Http\Controllers\Api\V1\NotificationApiController;
use App\Http\Controllers\Api\V1\VoteApiController;
use App\Http\Controllers\Api\V1\BookmarkApiController;
use App\Http\Controllers\Api\V1\SubscriptionApiController;
use App\Http\Controllers\Api\V1\PollApiController;
use App\Http\Controllers\Api\V1\TagApiController;
use App\Http\Controllers\Api\V1\BadgeApiController;
use App\Http\Controllers\Api\V1\UploadApiController;

/** @var Router $router */

$router->group('/api/v1', function (Router $r) {
    // Auth endpoints
    $r->post('/auth/register', [AuthApiController::class, 'register']);
    $r->post('/auth/login', [AuthApiController::class, 'login']);
    $r->post('/auth/forgot-password', [AuthApiController::class, 'forgotPassword']);
    $r->post('/auth/reset-password', [AuthApiController::class, 'resetPassword']);

    // Moderation
    $r->post('/reports', [ReportApiController::class, 'store']);

    // File Upload
    $r->post('/upload', [UploadApiController::class, 'upload']);

    // Categories
    $r->get('/categories', [CategoryApiController::class, 'index']);
    $r->post('/categories', [CategoryApiController::class, 'store']);

    // Tags
    $r->get('/tags', [TagApiController::class, 'index']);
    $r->post('/tags', [TagApiController::class, 'store']);

    // Badges
    $r->get('/badges', [BadgeApiController::class, 'index']);
    $r->get('/users/{userId}/badges', [BadgeApiController::class, 'userBadges']);

    // Polls
    $r->get('/polls/{id}', [PollApiController::class, 'show']);
    $r->post('/polls/{id}/vote', [PollApiController::class, 'vote']);

    // Threads
    $r->get('/threads', [ThreadApiController::class, 'index']);
    $r->post('/threads', [ThreadApiController::class, 'store']);
    $r->post('/threads/{threadId}/vote', [VoteApiController::class, 'voteThread']);
    $r->post('/threads/{threadId}/bookmark', [BookmarkApiController::class, 'toggle']);
    $r->post('/threads/{threadId}/subscribe', [SubscriptionApiController::class, 'toggle']);

    // Posts
    $r->get('/threads/{threadId}/posts', [PostApiController::class, 'index']);
    $r->post('/threads/{threadId}/posts', [PostApiController::class, 'store']);
    $r->post('/posts/{postId}/vote', [VoteApiController::class, 'votePost']);

    // Notifications
    $r->get('/notifications', [NotificationApiController::class, 'index']);

    // Conversations / Private Messaging
    $r->get('/conversations', [\App\Http\Controllers\Api\V1\ConversationApiController::class, 'index']);
    $r->post('/conversations', [\App\Http\Controllers\Api\V1\ConversationApiController::class, 'store']);
    $r->get('/conversations/{id}/messages', [\App\Http\Controllers\Api\V1\ConversationApiController::class, 'messages']);
    $r->post('/conversations/{id}/messages', [\App\Http\Controllers\Api\V1\ConversationApiController::class, 'sendMessage']);

    // Page Builder
    $r->get('/builder/components', [\App\Http\Controllers\Api\V1\PageBuilderApiController::class, 'components']);
    $r->get('/builder/layouts', [\App\Http\Controllers\Api\V1\PageBuilderApiController::class, 'layouts']);
    $r->get('/builder/layouts/{slug}', [\App\Http\Controllers\Api\V1\PageBuilderApiController::class, 'showLayout']);
    $r->post('/builder/layouts', [\App\Http\Controllers\Api\V1\PageBuilderApiController::class, 'saveLayout']);
    $r->delete('/builder/layouts/{slug}', [\App\Http\Controllers\Api\V1\PageBuilderApiController::class, 'deleteLayout']);
    $r->post('/builder/preview', [\App\Http\Controllers\Api\V1\PageBuilderApiController::class, 'preview']);

    // Theme Customizer & Multi-Theme Engine
    $r->get('/theme/available', [\App\Http\Controllers\Api\V1\ThemeCustomizerApiController::class, 'availableThemes']);
    $r->get('/theme/customize', [\App\Http\Controllers\Api\V1\ThemeCustomizerApiController::class, 'getCustomizations']);
    $r->post('/theme/customize', [\App\Http\Controllers\Api\V1\ThemeCustomizerApiController::class, 'saveCustomizations']);
    $r->post('/theme/reset', [\App\Http\Controllers\Api\V1\ThemeCustomizerApiController::class, 'reset']);
    $r->get('/theme/presets', [\App\Http\Controllers\Api\V1\ThemeEngineApiController::class, 'presets']);
    $r->post('/theme/presets/apply', [\App\Http\Controllers\Api\V1\ThemeEngineApiController::class, 'applyPreset']);
    $r->post('/theme/switch', [\App\Http\Controllers\Api\V1\ThemeEngineApiController::class, 'switchTheme']);
    $r->get('/theme/marketplace', [\App\Http\Controllers\Api\V1\ThemeMarketplaceApiController::class, 'marketplace']);
    $r->post('/theme/license/verify', [\App\Http\Controllers\Api\V1\ThemeMarketplaceApiController::class, 'verifyLicense']);
    $r->post('/theme/compile', [\App\Http\Controllers\Api\V1\ThemeMarketplaceApiController::class, 'compile']);
    $r->get('/theme/live-sync', [\App\Http\Controllers\Api\V1\ThemeMarketplaceApiController::class, 'liveSync']);
});

$router->group('/api/v2', function (Router $r) {
    $r->get('/version', function () {
        return new \App\Http\Psr7Response(200, ['Content-Type' => 'application/json'], json_encode([
            'version' => 'v2.0.0-beta',
            'status' => 'active',
        ]));
    });
});
