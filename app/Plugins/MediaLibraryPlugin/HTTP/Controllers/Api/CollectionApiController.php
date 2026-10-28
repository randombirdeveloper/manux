<?php

declare(strict_types=1);

namespace App\Plugins\MediaLibraryPlugin\HTTP\Controllers\Api;

use App\Core\Container;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Plugins\MediaLibraryPlugin\Application\Services\CollectionService;
use App\Plugins\MediaLibraryPlugin\Application\Services\MediaPolicyService;
use App\Plugins\MediaLibraryPlugin\Domain\Entities\MediaCustomList;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaVisibility;
use App\Plugins\MediaLibraryPlugin\Domain\Repositories\MediaListDiscoveryRepositoryInterface;
use App\Plugins\MediaLibraryPlugin\Domain\Repositories\MediaCustomListRepositoryInterface;
use Throwable;

class CollectionApiController
{
    private CollectionItemActionHandler $itemHandler;

    public function __construct(
        private CollectionService $collectionService,
        private MediaCustomListRepositoryInterface $listRepo,
        private MediaPolicyService $policyService,
        ?CollectionItemActionHandler $itemHandler = null,
        private ?MediaListDiscoveryRepositoryInterface $discoveryRepo = null
    ) {
        $this->itemHandler = $itemHandler ?? new CollectionItemActionHandler(
            $this->collectionService,
            $this->listRepo,
            $this->policyService
        );
        if ($this->discoveryRepo === null && class_exists(Container::class) && Container::getInstance()->has(MediaListDiscoveryRepositoryInterface::class)) {
            $this->discoveryRepo = Container::getInstance()->get(MediaListDiscoveryRepositoryInterface::class);
        }
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $user = $this->resolveUser($request);
        if ($user === null) {
            return $this->json(['error' => __('media.errors.unauthorized'), 'message' => __('media.errors.unauthorized')], 401);
        }

        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $lists = $this->listRepo->getUserLists((int)$user['id'], $tenantId, true);

        return $this->json([
            'lists' => array_map(fn ($l) => $this->formatListSummary($l), $lists),
        ]);
    }

    public function userCollections(Psr7Request $request): Psr7Response
    {
        $targetUserId = (int)($request->getAttribute('userId') ?? ($request->getQueryParams()['userId'] ?? 0));
        if ($targetUserId <= 0) {
            return $this->json(['error' => __('media.errors.not_found'), 'message' => __('media.errors.not_found')], 404);
        }

        $viewer = $this->resolveUser($request);
        $viewerId = $viewer !== null ? (int)$viewer['id'] : 0;
        $viewerRoleId = $viewer !== null && isset($viewer['role_id']) ? (int)$viewer['role_id'] : null;
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');

        $lists = $this->listRepo->getUserLists($targetUserId, $tenantId, true);
        $visibleLists = [];
        foreach ($lists as $list) {
            if ($this->policyService->canViewCustomList($viewerId, $viewerRoleId, $list)) {
                $visibleLists[] = $this->formatListSummary($list);
            }
        }

        return $this->json(['lists' => $visibleLists]);
    }

    public function show(Psr7Request $request): Psr7Response
    {
        $id = (int)($request->getAttribute('id') ?? ($request->getQueryParams()['id'] ?? 0));
        $list = $this->listRepo->findById($id);
        if ($list === null) {
            return $this->json(['error' => __('media.errors.list_not_found'), 'message' => __('media.errors.list_not_found')], 404);
        }

        $viewer = $this->resolveUser($request);
        $viewerId = $viewer !== null ? (int)$viewer['id'] : 0;
        $viewerRoleId = $viewer !== null && isset($viewer['role_id']) ? (int)$viewer['role_id'] : null;

        if (!$this->policyService->canViewCustomList($viewerId, $viewerRoleId, $list)) {
            return $this->json(['error' => __('media.errors.list_not_found'), 'message' => __('media.errors.list_not_found')], 404);
        }

        $items = $this->listRepo->getListItems($id);

        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $card = $this->discoveryRepo?->findCard('collection', $id, $viewerId, $viewerRoleId, $tenantId);
        $summary = $this->formatListSummary($list);
        if ($card !== null) {
            $summary['like_count'] = $card->getLikeCount();
            $summary['is_liked_by_viewer'] = $card->isLikedByViewer();
            $summary['media_profile'] = $card->getMediaProfile()->value;
        } else {
            $summary['like_count'] = 0;
            $summary['is_liked_by_viewer'] = false;
            $summary['media_profile'] = 'empty';
        }

        return $this->json([
            'list' => $summary,
            'items' => array_map(fn ($item) => [
                'id' => $item->getId(),
                'media_item_id' => $item->getMediaItemId(),
                'position' => $item->getPosition(),
                'notes' => $item->getNotes(),
                'media_item' => $item->getMediaItem() !== null ? [
                    'id' => $item->getMediaItem()->getId(),
                    'title' => $item->getMediaItem()->getTitleRomaji(),
                    'title_english' => $item->getMediaItem()->getTitleEnglish(),
                    'type' => $item->getMediaItem()->getType()->value,
                    'format' => $item->getMediaItem()->getFormat()->value,
                    'cover_image' => $item->getMediaItem()->getCoverImage(),
                ] : null,
            ], $items),
        ]);
    }

    public function create(Psr7Request $request): Psr7Response
    {
        $user = $this->resolveUser($request);
        if ($user === null) {
            return $this->json(['error' => __('media.errors.unauthorized'), 'message' => __('media.errors.unauthorized')], 401);
        }

        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        $title = trim((string)($body['title'] ?? ''));
        $slug = trim((string)($body['slug'] ?? ''));
        if ($slug === '') {
            $slug = 'list-' . time();
        }
        $description = !empty($body['description']) ? (string)$body['description'] : null;
        $visibilityStr = (string)($body['visibility'] ?? 'public');
        $visibility = MediaVisibility::tryFrom($visibilityStr) ?? MediaVisibility::PUBLIC;
        $isRanked = !empty($body['is_ranked']);
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');

        try {
            $list = $this->collectionService->create((int)$user['id'], $title, $slug, $description, $visibility, $isRanked, $tenantId);
            return $this->json(['success' => true, 'list' => $this->formatListSummary($list)]);
        } catch (Throwable $e) {
            return $this->json(['error' => $e->getMessage(), 'message' => $e->getMessage()], 400);
        }
    }

    public function update(Psr7Request $request): Psr7Response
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

        try {
            $updated = $this->collectionService->update((int)$user['id'], $id, $body);
            return $this->json(['success' => true, 'list' => $this->formatListSummary($updated)]);
        } catch (Throwable $e) {
            return $this->json(['error' => $e->getMessage(), 'message' => $e->getMessage()], 400);
        }
    }

    public function delete(Psr7Request $request): Psr7Response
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

        try {
            $this->collectionService->delete((int)$user['id'], $id);
            return $this->json(['success' => true]);
        } catch (Throwable $e) {
            return $this->json(['error' => $e->getMessage(), 'message' => $e->getMessage()], 400);
        }
    }

    public function addItem(Psr7Request $request): Psr7Response
    {
        return $this->itemHandler->addItem($request);
    }
    public function removeItem(Psr7Request $request): Psr7Response
    {
        return $this->itemHandler->removeItem($request);
    }
    public function reorder(Psr7Request $request): Psr7Response
    {
        return $this->itemHandler->reorder($request);
    }

    public function duplicate(Psr7Request $request): Psr7Response
    {
        $user = $this->resolveUser($request);
        if ($user === null) {
            return $this->json(['error' => __('media.discovery.login_to_duplicate'), 'message' => __('media.discovery.login_to_duplicate')], 401);
        }

        $id = (int)($request->getAttribute('id') ?? ($request->getQueryParams()['id'] ?? 0));
        $list = $this->listRepo->findById($id);
        if ($list === null) {
            return $this->json(['error' => __('media.errors.list_not_found'), 'message' => __('media.errors.list_not_found')], 404);
        }

        $viewerId = (int)$user['id'];
        $viewerRoleId = isset($user['role_id']) ? (int)$user['role_id'] : null;
        if (!$this->policyService->canViewCustomList($viewerId, $viewerRoleId, $list)) {
            return $this->json(['error' => __('media.errors.unauthorized'), 'message' => __('media.errors.unauthorized')], 403);
        }

        try {
            $newList = $this->collectionService->duplicate($viewerId, $id);
            $summary = $this->formatListSummary($newList);
            $slugOrId = $newList->getSlug() !== '' ? $newList->getSlug() : (string)$newList->getId();
            $redirectUrl = function_exists('route') ? route('media.collections.show', ['id' => $slugOrId]) : '/collections/' . $slugOrId;
            $summary['redirect_url'] = $redirectUrl;

            return $this->json(['success' => true, 'list' => $summary, 'redirect_url' => $redirectUrl]);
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
        return $authUserId > 0 ? ['id' => $authUserId, 'role_id' => isset($_SESSION['role_id']) ? (int)$_SESSION['role_id'] : null] : null;
    }

    private function formatListSummary(MediaCustomList $list): array
    {
        return [
            'id' => $list->getId(),
            'user_id' => $list->getUserId(),
            'title' => $list->getTitle(),
            'slug' => $list->getSlug(),
            'description' => $list->getDescription(),
            'visibility' => $list->getVisibility()->value,
            'cover_image_path' => $list->getCoverImagePath(),
            'cover_entry_id' => $list->getCoverEntryId(),
            'is_ranked' => $list->isRanked(),
            'entries_count' => $list->getEntriesCount(),
            'created_at' => $list->getCreatedAt(),
            'updated_at' => $list->getUpdatedAt(),
        ];
    }

    private function json(array $data, int $status = 200): Psr7Response
    {
        return new Psr7Response($status, ['Content-Type' => 'application/json; charset=utf-8'], json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}');
    }
}
