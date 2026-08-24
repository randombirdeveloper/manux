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

/** @var Router $router */

$router->group('/api/v1', function (Router $r) {
    // Auth endpoints
    $r->post('/auth/register', [AuthApiController::class, 'register']);
    $r->post('/auth/login', [AuthApiController::class, 'login']);
    $r->post('/auth/forgot-password', [AuthApiController::class, 'forgotPassword']);
    $r->post('/auth/reset-password', [AuthApiController::class, 'resetPassword']);

    // Categories
    $r->get('/categories', [CategoryApiController::class, 'index']);
    $r->post('/categories', [CategoryApiController::class, 'store']);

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
});
