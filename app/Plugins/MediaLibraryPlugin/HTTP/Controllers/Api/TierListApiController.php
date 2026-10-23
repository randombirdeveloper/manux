<?php

declare(strict_types=1);

namespace App\Plugins\MediaLibraryPlugin\HTTP\Controllers\Api;

use App\Core\Container;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Plugins\MediaLibraryPlugin\Application\Services\MediaPolicyService;
use App\Plugins\MediaLibraryPlugin\Application\Services\TierListService;
use App\Plugins\MediaLibraryPlugin\Domain\Entities\MediaTierList;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaVisibility;
use App\Plugins\MediaLibraryPlugin\Domain\Repositories\MediaListDiscoveryRepositoryInterface;
use App\Plugins\MediaLibraryPlugin\Domain\Repositories\MediaTierListRepositoryInterface;
use Throwable;

class TierListApiController
{
    public function __construct(
        private TierListService $tierListService,
        private MediaTierListRepositoryInterface $tierListRepo,
        private MediaPolicyService $policyService,
        private ?MediaListDiscoveryRepositoryInterface $discoveryRepo = null
    ) {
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
        $lists = $this->tierListRepo->getUserTierLists((int)$user['id'], $tenantId, true);

        return $this->json([
            'tier_lists' => array_map(fn ($t) => $this->formatTierList($t), $lists),
        ]);
    }

    public function userTierLists(Psr7Request $request): Psr7Response
    {
        $targetUserId = (int)($request->getAttribute('userId') ?? ($request->getQueryParams()['userId'] ?? 0));
        if ($targetUserId <= 0) {
            return $this->json(['error' => __('media.errors.not_found'), 'message' => __('media.errors.not_found')], 404);
        }

        $viewer = $this->resolveUser($request);
        $viewerId = $viewer !== null ? (int)$viewer['id'] : 0;
        $viewerRoleId = $viewer !== null && isset($viewer['role_id']) ? (int)$viewer['role_id'] : null;
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');

        $lists = $this->tierListRepo->getUserTierLists($targetUserId, $tenantId, true);
        $visible = [];
        foreach ($lists as $tierList) {
            if ($this->policyService->canViewTierList($viewerId, $viewerRoleId, $tierList)) {
                $visible[] = $this->formatTierList($tierList);
            }
        }

        return $this->json(['tier_lists' => $visible]);
    }

    public function show(Psr7Request $request): Psr7Response
    {
        $id = (int)($request->getAttribute('id') ?? ($request->getQueryParams()['id'] ?? 0));
        $tierList = $this->tierListRepo->findById($id);
        if ($tierList === null) {
            return $this->json(['error' => __('media.errors.tier_list_not_found'), 'message' => __('media.errors.tier_list_not_found')], 404);
        }

        $viewer = $this->resolveUser($request);
        $viewerId = $viewer !== null ? (int)$viewer['id'] : 0;
        $viewerRoleId = $viewer !== null && isset($viewer['role_id']) ? (int)$viewer['role_id'] : null;

        if (!$this->policyService->canViewTierList($viewerId, $viewerRoleId, $tierList)) {
            return $this->json(['error' => __('media.errors.tier_list_not_found'), 'message' => __('media.errors.tier_list_not_found')], 404);
        }

        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $card = $this->discoveryRepo?->findCard('tier', $id, $viewerId, $viewerRoleId, $tenantId);
        $summary = $this->formatTierList($tierList);
        if ($card !== null) {
            $summary['like_count'] = $card->getLikeCount();
            $summary['is_liked_by_viewer'] = $card->isLikedByViewer();
            $summary['media_profile'] = $card->getMediaProfile()->value;
        } else {
            $summary['like_count'] = 0;
            $summary['is_liked_by_viewer'] = false;
            $summary['media_profile'] = 'empty';
        }

        return $this->json(['tier_list' => $summary]);
    }

    public function create(Psr7Request $request): Psr7Response
    {
        $user = $this->resolveUser($request);
        if ($user === null) {
            return $this->json(['error' => __('media.errors.unauthorized'), 'message' => __('media.errors.unauthorized')], 401);
        }

        $body = $request->getParsedBody();
        $title = trim((string)($body['title'] ?? ''));
        $slug = trim((string)($body['slug'] ?? ''));
        if ($slug === '') {
            $slug = 'tier-' . time();
        }
        $description = !empty($body['description']) ? (string)$body['description'] : null;
        $visibilityStr = (string)($body['visibility'] ?? 'public');
        $visibility = MediaVisibility::tryFrom($visibilityStr) ?? MediaVisibility::PUBLIC;
        $templateId = isset($body['template_id']) && (int)$body['template_id'] > 0 ? (int)$body['template_id'] : null;
        $tiers = isset($body['tiers']) && is_array($body['tiers']) ? $body['tiers'] : [];
        $coverImagePath = !empty($body['cover_image_path']) ? (string)$body['cover_image_path'] : null;
        $coverEntryId = isset($body['cover_entry_id']) && (int)$body['cover_entry_id'] > 0 ? (int)$body['cover_entry_id'] : null;
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');

        try {
            if ($templateId !== null) {
                $tierList = $this->tierListService->createFromTemplate((int)$user['id'], $templateId, $title, $slug, $visibility);
            } else {
                $tierList = $this->tierListService->create((int)$user['id'], $title, $slug, $description, $visibility, null, $tiers, $coverImagePath, $coverEntryId, $tenantId);
            }

            return $this->json(['success' => true, 'tier_list' => $this->formatTierList($tierList)]);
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
        $tierList = $this->tierListRepo->findById($id);
        if ($tierList === null) {
            return $this->json(['error' => __('media.errors.tier_list_not_found'), 'message' => __('media.errors.tier_list_not_found')], 404);
        }

        $roleId = isset($user['role_id']) ? (int)$user['role_id'] : null;
        if (!$this->policyService->canManageTierList((int)$user['id'], $roleId, $tierList)) {
            return $this->json(['error' => __('media.errors.unauthorized'), 'message' => __('media.errors.unauthorized')], 403);
        }

        $body = (array)($request->getParsedBody() ?? []);

        try {
            $updated = $this->tierListService->update((int)$user['id'], $id, $body);
            return $this->json(['success' => true, 'tier_list' => $this->formatTierList($updated)]);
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
        $tierList = $this->tierListRepo->findById($id);
        if ($tierList === null) {
            return $this->json(['error' => __('media.errors.tier_list_not_found'), 'message' => __('media.errors.tier_list_not_found')], 404);
        }

        $roleId = isset($user['role_id']) ? (int)$user['role_id'] : null;
        if (!$this->policyService->canManageTierList((int)$user['id'], $roleId, $tierList)) {
            return $this->json(['error' => __('media.errors.unauthorized'), 'message' => __('media.errors.unauthorized')], 403);
        }

        try {
            $this->tierListService->delete((int)$user['id'], $id);
            return $this->json(['success' => true]);
        } catch (Throwable $e) {
            return $this->json(['error' => $e->getMessage(), 'message' => $e->getMessage()], 400);
        }
    }

    public function duplicate(Psr7Request $request): Psr7Response
    {
        $user = $this->resolveUser($request);
        if ($user === null) {
            return $this->json(['error' => __('media.discovery.login_to_duplicate'), 'message' => __('media.discovery.login_to_duplicate')], 401);
        }

        $id = (int)($request->getAttribute('id') ?? ($request->getQueryParams()['id'] ?? 0));
        $tierList = $this->tierListRepo->findById($id);
        if ($tierList === null) {
            return $this->json(['error' => __('media.errors.tier_list_not_found'), 'message' => __('media.errors.tier_list_not_found')], 404);
        }

        $viewerId = (int)$user['id'];
        $viewerRoleId = isset($user['role_id']) ? (int)$user['role_id'] : null;
        if (!$this->policyService->canViewTierList($viewerId, $viewerRoleId, $tierList)) {
            return $this->json(['error' => __('media.errors.unauthorized'), 'message' => __('media.errors.unauthorized')], 403);
        }

        try {
            $newList = $this->tierListService->duplicate($viewerId, $id);
            $summary = $this->formatTierList($newList);
            $redirectUrl = function_exists('route')
                ? route('media.tierlists.edit', ['id' => (string)$newList->getId()])
                : '/tier-lists/' . $newList->getId() . '/edit';
            $summary['redirect_url'] = $redirectUrl;

            return $this->json(['success' => true, 'tier_list' => $summary, 'redirect_url' => $redirectUrl]);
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

    private function formatTierList(MediaTierList $tierList): array
    {
        return [
            'id' => $tierList->getId(),
            'user_id' => $tierList->getUserId(),
            'template_id' => $tierList->getTemplateId(),
            'title' => $tierList->getTitle(),
            'slug' => $tierList->getSlug(),
            'description' => $tierList->getDescription(),
            'visibility' => $tierList->getVisibility()->value,
            'cover_image_path' => $tierList->getCoverImagePath(),
            'cover_entry_id' => $tierList->getCoverEntryId(),
            'tiers' => $tierList->getTiers(),
            'created_at' => $tierList->getCreatedAt(),
            'updated_at' => $tierList->getUpdatedAt(),
        ];
    }

    private function json(array $data, int $status = 200): Psr7Response
    {
        return new Psr7Response($status, ['Content-Type' => 'application/json; charset=utf-8'], json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) ?: '{}');
    }
}
