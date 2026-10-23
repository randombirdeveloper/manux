<?php

declare(strict_types=1);

namespace App\Plugins\MediaLibraryPlugin\HTTP\Controllers\Api;

use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Plugins\MediaLibraryPlugin\Application\Services\CollectionService;
use App\Plugins\MediaLibraryPlugin\Application\Services\MediaPolicyService;
use App\Plugins\MediaLibraryPlugin\Domain\Repositories\MediaCustomListRepositoryInterface;
use Throwable;

class CollectionItemActionHandler
{
    public function __construct(
        private CollectionService $collectionService,
        private MediaCustomListRepositoryInterface $listRepo,
        private MediaPolicyService $policyService
    ) {
    }

    public function addItem(Psr7Request $request): Psr7Response
    {
        $user = $this->resolveUser($request);
        if ($user === null) {
            return $this->json(['error' => __('media.errors.unauthorized'), 'message' => __('media.errors.unauthorized')], 401);
        }

        $id = (int)($request->getAttribute('id') ?? ($request->getQueryParams()['id'] ?? 0));
        $list = $this->listRepo->findById($id);
        if ($list === null) {
            return $this->json(['error' => __('media.errors.list_not_found'), 'message' => __('media.errors.list_not_found')], 404);
        }

        $roleId = isset($user['role_id']) ? (int)$user['role_id'] : null;
        if (!$this->policyService->canManageCustomList((int)$user['id'], $roleId, $list)) {
            return $this->json(['error' => __('media.errors.unauthorized'), 'message' => __('media.errors.unauthorized')], 403);
        }

        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        $mediaItemId = (int)($body['media_item_id'] ?? 0);
        $notes = !empty($body['notes']) ? (string)$body['notes'] : null;

        try {
            $item = $this->collectionService->addItem((int)$user['id'], $id, $mediaItemId, $notes);
            return $this->json(['success' => true, 'item_id' => $item->getId()]);
        } catch (Throwable $e) {
            return $this->json(['error' => $e->getMessage(), 'message' => $e->getMessage()], 400);
        }
    }

    public function removeItem(Psr7Request $request): Psr7Response
    {
        $user = $this->resolveUser($request);
        if ($user === null) {
            return $this->json(['error' => __('media.errors.unauthorized'), 'message' => __('media.errors.unauthorized')], 401);
        }

        $id = (int)($request->getAttribute('id') ?? ($request->getQueryParams()['id'] ?? 0));
        $mediaItemId = (int)($request->getAttribute('mediaItemId') ?? ($request->getQueryParams()['mediaItemId'] ?? 0));
        $list = $this->listRepo->findById($id);
        if ($list === null) {
            return $this->json(['error' => __('media.errors.list_not_found'), 'message' => __('media.errors.list_not_found')], 404);
        }

        $roleId = isset($user['role_id']) ? (int)$user['role_id'] : null;
        if (!$this->policyService->canManageCustomList((int)$user['id'], $roleId, $list)) {
            return $this->json(['error' => __('media.errors.unauthorized'), 'message' => __('media.errors.unauthorized')], 403);
        }

        try {
            $this->collectionService->removeItem((int)$user['id'], $id, $mediaItemId);
            return $this->json(['success' => true]);
        } catch (Throwable $e) {
            return $this->json(['error' => $e->getMessage(), 'message' => $e->getMessage()], 400);
        }
    }

    public function reorder(Psr7Request $request): Psr7Response
    {
        $user = $this->resolveUser($request);
        if ($user === null) {
            return $this->json(['error' => __('media.errors.unauthorized'), 'message' => __('media.errors.unauthorized')], 401);
        }

        $id = (int)($request->getAttribute('id') ?? ($request->getQueryParams()['id'] ?? 0));
        $list = $this->listRepo->findById($id);
        if ($list === null) {
            return $this->json(['error' => __('media.errors.list_not_found'), 'message' => __('media.errors.list_not_found')], 404);
        }

        $roleId = isset($user['role_id']) ? (int)$user['role_id'] : null;
        if (!$this->policyService->canManageCustomList((int)$user['id'], $roleId, $list)) {
            return $this->json(['error' => __('media.errors.unauthorized'), 'message' => __('media.errors.unauthorized')], 403);
        }

        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        $orderedIds = isset($body['media_item_ids']) && is_array($body['media_item_ids']) ? $body['media_item_ids'] : [];

        try {
            $this->collectionService->reorderItems((int)$user['id'], $id, $orderedIds);
            return $this->json(['success' => true]);
        } catch (Throwable $e) {
            return $this->json(['error' => $e->getMessage(), 'message' => $e->getMessage()], 400);
        }
    }

    private function resolveUser(Psr7Request $request): ?array
    {
        $sessionUser = $_SESSION['user'] ?? null;
        if (is_array($sessionUser) && !empty($sessionUser['id'])) {
            return $sessionUser;
        }

        $authUserId = (int)($request->getAttribute('auth_user_id') ?? ($_SESSION['user_id'] ?? 0));
        if ($authUserId > 0) {
            return [
                'id' => $authUserId,
                'role_id' => isset($_SESSION['role_id']) ? (int)$_SESSION['role_id'] : null,
            ];
        }

        return null;
    }

    private function json(array $data, int $status = 200): Psr7Response
    {
        return new Psr7Response($status, [
            'Content-Type' => 'application/json; charset=utf-8',
        ], json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}');
    }
}
