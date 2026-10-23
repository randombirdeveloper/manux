<?php

declare(strict_types=1);

namespace App\Plugins\MediaLibraryPlugin\HTTP\Controllers\Web;

use App\Core\Container;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;
use App\Plugins\MediaLibraryPlugin\Application\Services\LibraryService;
use App\Plugins\MediaLibraryPlugin\Application\Services\MediaPolicyService;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaLibraryStatus;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaType;
use App\Plugins\MediaLibraryPlugin\Domain\Repositories\MediaCustomListRepositoryInterface;
use App\Plugins\MediaLibraryPlugin\Domain\Repositories\MediaListDiscoveryRepositoryInterface;
use App\Plugins\MediaLibraryPlugin\Domain\Repositories\MediaItemRepositoryInterface;
use App\View\TemplateEngine;

class MediaLibraryWebController
{
    public function __construct(
        private TemplateEngine $view,
        private MediaItemRepositoryInterface $itemRepo,
        private LibraryService $libraryService,
        private MediaCustomListRepositoryInterface $listRepo,
        private MediaPolicyService $policyService,
        private ?UserRepositoryInterface $userRepo = null,
        private ?MediaListDiscoveryRepositoryInterface $discoveryRepo = null
    ) {
        if ($this->userRepo === null && class_exists(Container::class) && Container::getInstance()->has(UserRepositoryInterface::class)) {
            $this->userRepo = Container::getInstance()->get(UserRepositoryInterface::class);
        }
        if ($this->discoveryRepo === null && class_exists(Container::class) && Container::getInstance()->has(MediaListDiscoveryRepositoryInterface::class)) {
            $this->discoveryRepo = Container::getInstance()->get(MediaListDiscoveryRepositoryInterface::class);
        }
    }

    public function catalog(Psr7Request $request): Psr7Response
    {
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $params = $request->getQueryParams();
        $page = max(1, (int)($params['page'] ?? 1));
        $perPage = 20;

        $filters = [
            'type' => $params['type'] ?? null,
            'format' => $params['format'] ?? null,
            'status' => $params['status'] ?? null,
            'search' => $params['search'] ?? null,
            'order_by' => $params['order_by'] ?? null,
        ];

        $items = $this->itemRepo->paginate($tenantId, $page, $perPage, $filters);
        $total = $this->itemRepo->count($tenantId, $filters);
        $totalPages = max(1, (int)ceil($total / $perPage));

        return $this->renderHtml($request, 'plugin.media::catalog/index', [
            'title' => (string)__('media.nav.catalog'),
            'items' => $items,
            'total' => $total,
            'page' => $page,
            'totalPages' => $totalPages,
            'filters' => $filters,
        ]);
    }

    public function itemDetail(Psr7Request $request): Psr7Response
    {
        $rawParam = trim((string)($request->getAttribute('id') ?? ''));
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');

        $item = null;
        if ($rawParam !== '') {
            if (ctype_digit($rawParam) && (int)$rawParam > 0) {
                $item = $this->itemRepo->findById((int)$rawParam);
            } elseif (preg_match('/^(\d+)-/', $rawParam, $matches)) {
                $item = $this->itemRepo->findById((int)$matches[1]);
            }
        }

        if ($item === null) {
            return $this->missingResponse($request, 'media.errors.item_not_found', 'media');
        }

        $viewer = $_SESSION['user'] ?? null;
        $viewerId = $viewer !== null ? (int)$viewer['id'] : 0;
        $viewerRoleId = $viewer !== null && isset($viewer['role_id']) ? (int)$viewer['role_id'] : null;
        $myLists = $viewerId > 0 ? $this->listRepo->getUserLists($viewerId, $tenantId, true) : [];

        $relatedCards = [];
        if ($this->discoveryRepo !== null) {
            $filters = \App\Plugins\MediaLibraryPlugin\Application\DTOs\MediaListDiscoveryFilters::fromArray([
                'kind' => 'all',
                'media' => $item->getType()->value,
                'visibility' => 'all',
                'sort' => 'likes_desc',
                'page' => 1,
                'per_page' => 4,
            ]);
            $relatedCards = $this->discoveryRepo->paginate($filters, $viewerId, $viewerRoleId, $tenantId)->getItems();
        }

        $similarItems = array_slice(array_values(array_filter(
            $this->itemRepo->paginate($tenantId, 1, 7, ['type' => $item->getType()->value]),
            fn ($candidate) => $candidate->getId() !== $item->getId()
        )), 0, 6);

        return $this->renderHtml($request, 'plugin.media::catalog/show', [
            'title' => $item->getTitleRomaji(),
            'item' => $item,
            'myLists' => $myLists,
            'relatedCards' => $relatedCards,
            'similarItems' => $similarItems,
            'isLoggedIn' => $viewerId > 0,
            'currentUser' => $viewer,
        ]);
    }

    public function myLibrary(Psr7Request $request): Psr7Response
    {
        $user = $_SESSION['user'] ?? null;
        if ($user === null) {
            return new Psr7Response(302, ['Location' => route('login')]);
        }

        $userId = (int)$user['id'];
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $params = $request->getQueryParams();

        $filters = [
            'type' => !empty($params['type']) ? (string)$params['type'] : 'anime',
            'status' => !empty($params['status']) ? (string)$params['status'] : null,
            'order_by' => $params['order_by'] ?? 'updated_desc',
            'search' => $params['search'] ?? null,
        ];

        return $this->renderHtml($request, 'plugin.media::library/index', [
            'title' => (string)__('media.nav.my_library'),
            'user' => $user,
            'entries' => $this->libraryService->getUserLibrary($userId, $tenantId, $filters),
            'stats' => $this->libraryService->getUserStatistics($userId, $tenantId),
            'filters' => $filters,
            'isOwner' => true,
        ]);
    }

    public function userLibrary(Psr7Request $request): Psr7Response
    {
        $username = ltrim((string)($request->getAttribute('username') ?? ''), '@');
        $targetUser = ($this->userRepo !== null && $username !== '') ? $this->userRepo->findByUsername($username) : null;

        if ($targetUser === null) {
            return $this->missingResponse($request, 'media.errors.not_found', 'library');
        }

        $viewer = $_SESSION['user'] ?? null;
        $viewerId = $viewer !== null ? (int)$viewer['id'] : 0;
        $viewerRoleId = $viewer !== null ? (int)$viewer['role_id'] : null;
        $targetUserId = (int)$targetUser->id;
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $params = $request->getQueryParams();

        $filters = [
            'type' => $params['type'] ?? 'anime',
            'status' => $params['status'] ?? null,
            'order_by' => $params['order_by'] ?? 'updated_desc',
            'search' => $params['search'] ?? null,
            'is_private' => $viewerId === $targetUserId ? null : 0,
        ];

        $allEntries = $this->libraryService->getUserLibrary($targetUserId, $tenantId, $filters);
        $visibleEntries = array_values(array_filter(
            $allEntries,
            fn ($entry) => $this->policyService->canViewEntry($viewerId, $viewerRoleId, $entry)
        ));

        return $this->renderHtml($request, 'plugin.media::library/user', [
            'title' => (string)$targetUser->username,
            'targetUser' => $targetUser,
            'entries' => $visibleEntries,
            'stats' => $this->libraryService->getUserStatistics($targetUserId, $tenantId),
            'filters' => $filters,
            'isOwner' => $viewerId === $targetUserId,
        ]);
    }

    public function collections(Psr7Request $request): Psr7Response
    {
        $user = $_SESSION['user'] ?? null;
        $userId = $user !== null ? (int)$user['id'] : 0;
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $myLists = $userId > 0 ? $this->listRepo->getUserLists($userId, $tenantId, true) : [];

        return $this->renderHtml($request, 'plugin.media::collections/index', [
            'title' => (string)__('media.nav.custom_lists'),
            'myLists' => $myLists,
            'isLoggedIn' => $userId > 0,
        ]);
    }

    public function collectionDetail(Psr7Request $request): Psr7Response
    {
        $rawParam = trim((string)($request->getAttribute('id') ?? ''));
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');

        $list = null;
        if ($rawParam !== '') {
            if (ctype_digit($rawParam) && (int)$rawParam > 0) {
                $list = $this->listRepo->findById((int)$rawParam) ?? $this->listRepo->findBySlug($rawParam, null, $tenantId);
            } else {
                $list = $this->listRepo->findBySlug($rawParam, null, $tenantId);
                if ($list === null && preg_match('/^(\d+)-/', $rawParam, $matches)) {
                    $list = $this->listRepo->findById((int)$matches[1]);
                }
            }
        }

        if ($list === null) {
            return $this->missingResponse($request, 'media.errors.list_not_found', 'collection');
        }

        $viewer = $_SESSION['user'] ?? null;
        $viewerId = $viewer !== null ? (int)$viewer['id'] : 0;
        $viewerRoleId = $viewer !== null ? (int)$viewer['role_id'] : null;

        if (!$this->policyService->canViewCustomList($viewerId, $viewerRoleId, $list)) {
            return $this->missingResponse($request, 'media.errors.list_not_found', 'collection');
        }

        $listId = (int)$list->getId();
        $author = $this->userRepo?->find($list->getUserId());
        if ($author !== null && !empty($author->avatar) && class_exists(\App\Config\UploadPathConfig::class)) {
            $author->avatar = \App\Config\UploadPathConfig::getAvatarUrl((string)$author->avatar);
        }

        return $this->renderHtml($request, 'plugin.media::collections/show', [
            'title' => $list->getTitle(),
            'list' => $list,
            'items' => $this->listRepo->getListItems($listId),
            'isOwner' => $viewerId === $list->getUserId(),
            'author' => $author,
            'card' => $this->discoveryRepo?->findCard('collection', $listId, $viewerId, $viewerRoleId, $tenantId),
            'isLoggedIn' => $viewerId > 0,
            'currentUser' => $viewer,
        ]);
    }

    private function renderHtml(Psr7Request $request, string $template, array $data, int $status = 200): Psr7Response
    {
        $html = $this->view->render($template, $data, $this->resolveLayout($request));
        return new Psr7Response($status, ['Content-Type' => 'text/html; charset=utf-8'], $html);
    }

    private function missingResponse(Psr7Request $request, string $titleKey, string $contentType, int $status = 404): Psr7Response
    {
        return $this->renderHtml($request, 'errors/content-missing', [
            'title' => __($titleKey),
            'message' => __('messages.content_missing_desc'),
            'contentType' => $contentType,
        ], $status);
    }

    private function resolveLayout(Psr7Request $request): ?string
    {
        if ((bool)$request->getAttribute('is_history_restore', false) || $request->getHeaderLine('HX-History-Restore-Request') === 'true') {
            return 'layouts/main';
        }
        $isHtmx = (bool)$request->getAttribute('is_htmx', false) || $request->getHeaderLine('HX-Request') === 'true';
        $isBoosted = (bool)$request->getAttribute('is_boosted', false) || $request->getHeaderLine('HX-Boosted') === 'true';

        return ($isHtmx && !$isBoosted) ? null : 'layouts/main';
    }
}
