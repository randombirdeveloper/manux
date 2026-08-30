<?php

declare(strict_types=1);

namespace App\Plugins\UserBlockPlugin\Controllers;

use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Plugins\UserBlockPlugin\Services\UserBlockManager;

class UserBlockApiController extends ApiController
{
    private UserBlockManager $manager;

    public function __construct(?UserBlockManager $manager = null)
    {
        $this->manager = $manager ?? new UserBlockManager();
    }

    public function list(Psr7Request $request): Psr7Response
    {
        $userId = (int)($_SESSION['user_id'] ?? 1);
        $blockedIds = $this->manager->getBlockedUserIds($userId);

        return $this->jsonResponse([
            'data' => $blockedIds,
            'count' => count($blockedIds),
        ]);
    }

    public function block(Psr7Request $request): Psr7Response
    {
        $currentUserId = (int)($_SESSION['user_id'] ?? 1);
        $currentUserRole = (int)($_SESSION['role_id'] ?? 2);
        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];

        $targetId = (int)($body['user_id'] ?? 0);
        if ($targetId <= 0) {
            return $this->errorResponse(__('validation.required', ['field' => 'user_id']), 422);
        }

        $this->manager->blockUser($currentUserId, $targetId, $currentUserRole);

        return $this->jsonResponse([
            'message' => __('plugins.user_block.blocked_success'),
            'blocked_id' => $targetId,
        ]);
    }

    public function unblock(Psr7Request $request, int $id): Psr7Response
    {
        $currentUserId = (int)($_SESSION['user_id'] ?? 1);
        $success = $this->manager->unblockUser($currentUserId, $id);

        if (!$success) {
            return $this->errorResponse(__('plugins.user_block.not_found'), 404);
        }

        return $this->jsonResponse([
            'message' => __('plugins.user_block.unblocked_success'),
        ]);
    }
}
