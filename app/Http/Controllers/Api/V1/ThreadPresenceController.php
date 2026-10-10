<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Services\ThreadPresenceService;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final class ThreadPresenceController extends ApiController
{
    public function __construct(
        private readonly ThreadPresenceService $presenceService
    ) {
    }

    public function ping(ServerRequestInterface $request, array $args = []): ResponseInterface
    {
        $threadId = (int)($args['id'] ?? $request->getQueryParams()['thread_id'] ?? 0);
        if ($threadId <= 0) {
            return $this->jsonResponse(['status' => 'error', 'message' => 'Invalid thread ID'], 400);
        }

        $user = $request->getAttribute('user');
        $userId = is_array($user) ? ($user['id'] ?? session_id()) : (is_object($user) ? ($user->id ?? session_id()) : session_id());
        $username = is_array($user) ? ($user['username'] ?? null) : (is_object($user) ? ($user->username ?? null) : null);
        $avatarUrl = is_array($user) ? ($user['avatar_url'] ?? null) : (is_object($user) ? ($user->avatar_url ?? null) : null);

        $result = $this->presenceService->ping($threadId, $userId, $username, $avatarUrl);

        return $this->jsonResponse([
            'status' => 'success',
            'data' => $result,
        ]);
    }

    public function viewers(ServerRequestInterface $request, array $args = []): ResponseInterface
    {
        $threadId = (int)($args['id'] ?? $request->getQueryParams()['thread_id'] ?? 0);
        if ($threadId <= 0) {
            return $this->jsonResponse(['status' => 'error', 'message' => 'Invalid thread ID'], 400);
        }

        $result = $this->presenceService->getViewers($threadId);

        return $this->jsonResponse([
            'status' => 'success',
            'data' => $result,
        ]);
    }
}
