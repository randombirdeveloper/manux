<?php

declare(strict_types=1);

namespace App\Plugins\UserBlockPlugin\Controllers;

use App\Domain\Enums\UserRole;
use App\Exceptions\ValidationException;
use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Psr7Response;
use App\Plugins\UserBlockPlugin\Services\UserBlockManager;
use Psr\Http\Message\ServerRequestInterface;

class UserBlockApiController extends ApiController
{
    private UserBlockManager $manager;

    public function __construct(?UserBlockManager $manager = null)
    {
        $this->manager = $manager ?? new UserBlockManager();
    }

    public function list(ServerRequestInterface $request): Psr7Response
    {
        $userId = $this->resolveUserId($request);
        if ($userId <= 0) {
            return $this->jsonResponse([]);
        }

        $blockedIds = array_values(array_map('intval', $this->manager->getBlockedUserIds($userId)));

        return $this->jsonResponse($blockedIds);
    }

    public function block(ServerRequestInterface $request): Psr7Response
    {
        $currentUserId = $this->resolveUserId($request);
        if ($currentUserId <= 0) {
            return $this->jsonError(__('errors.unauthorized'), 401);
        }

        $currentUserRole = (int)($_SESSION['role_id'] ?? ($request->getAttribute('role_id') ?? UserRole::MEMBER->value));
        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];

        $targetId = (int)($body['user_id'] ?? 0);
        if ($targetId <= 0) {
            return $this->jsonError(__('validation.required', ['field' => 'user_id']), 422, ['field' => 'user_id']);
        }

        try {
            $this->manager->blockUser($currentUserId, $targetId, $currentUserRole);
        } catch (ValidationException $e) {
            return $this->jsonError($e->getMessage(), 422, $e->getErrors());
        }

        return $this->jsonResponse([
            'message' => __('plugins.user_block.blocked_success'),
            'blocked_id' => $targetId,
        ]);
    }

    public function unblock(ServerRequestInterface $request, int|string $id = 0): Psr7Response
    {
        $currentUserId = $this->resolveUserId($request);
        if ($currentUserId <= 0) {
            return $this->jsonError(__('errors.unauthorized'), 401);
        }

        $targetId = (int)$id;
        if ($targetId <= 0) {
            $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
            $targetId = (int)($body['user_id'] ?? 0);
        }

        if ($targetId <= 0) {
            return $this->jsonError(__('validation.required', ['field' => 'user_id']), 422, ['field' => 'user_id']);
        }

        $success = $this->manager->unblockUser($currentUserId, $targetId);

        if (!$success) {
            return $this->jsonError(__('plugins.user_block.not_found'), 404);
        }

        return $this->jsonResponse([
            'message' => __('plugins.user_block.unblocked_success'),
        ]);
    }

    private function resolveUserId(ServerRequestInterface $request): int
    {
        $attrId = (int)$request->getAttribute('auth_user_id', 0);
        if ($attrId > 0) {
            return $attrId;
        }

        if (!empty($_SESSION['user_id'])) {
            return (int)$_SESSION['user_id'];
        }

        if (!empty($_SESSION['user']['id'])) {
            return (int)$_SESSION['user']['id'];
        }

        if (!empty($_SESSION['admin_user_id'])) {
            return (int)$_SESSION['admin_user_id'];
        }

        return $this->currentUserId($request);
    }
}
