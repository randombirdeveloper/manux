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

        $data = [
            'items' => $items,
            'total' => $total,
            'page' => $page,
            'totalPages' => $totalPages,
            'filters' => $filters,
        ];

        $layout = $this->resolveLayout($request);
        $html = $this->view->render('plugin.media::catalog/index', $data, $layout);

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=utf-8'], $html);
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

        $status = !empty($params['status']) ? (string)$params['status'] : null;
        $type = !empty($params['type']) ? (string)$params['type'] : 'anime';

        $filters = [
            'type' => $type,
            'status' => $status,
            'order_by' => $params['order_by'] ?? 'updated_desc',
            'search' => $params['search'] ?? null,
        ];

        $entries = $this->libraryService->getUserLibrary($userId, $tenantId, $filters);
        $stats = $this->libraryService->getUserStatistics($userId, $tenantId);

        $data = [
            'user' => $user,
            'entries' => $entries,
            'stats' => $stats,
            'filters' => $filters,
            'isOwner' => true,
        ];

        $layout = $this->resolveLayout($request);
        $html = $this->view->render('plugin.media::library/index', $data, $layout);

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=utf-8'], $html);
    }

    public function userLibrary(Psr7Request $request): Psr7Response
    {
        $username = (string)($request->getAttribute('username') ?? '');
        $username = ltrim($username, '@');

        $targetUser = null;
        if ($this->userRepo !== null && $username !== '') {
            $targetUser = $this->userRepo->findByUsername($username);
        }

        if ($targetUser === null) {
            $html = $this->view->render('errors/404', [
                'message' => __('media.errors.not_found'),
            ], $this->resolveLayout($request));
            return new Psr7Response(404, ['Content-Type' => 'text/html; charset=utf-8'], $html);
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
        $visibleEntries = [];
        foreach ($allEntries as $entry) {
            if ($this->policyService->canViewEntry($viewerId, $viewerRoleId, $entry)) {
                $visibleEntries[] = $entry;
            }
        }

        $stats = $this->libraryService->getUserStatistics($targetUserId, $tenantId);

        $data = [
            'targetUser' => $targetUser,
            'entries' => $visibleEntries,
            'stats' => $stats,
            'filters' => $filters,
            'isOwner' => $viewerId === $targetUserId,
        ];

        $layout = $this->resolveLayout($request);
        $html = $this->view->render('plugin.media::library/user', $data, $layout);

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=utf-8'], $html);
    }

    public function collections(Psr7Request $request): Psr7Response
    {
        $user = $_SESSION['user'] ?? null;
        $userId = $user !== null ? (int)$user['id'] : 0;
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');

        $myLists = [];
        if ($userId > 0) {
            $myLists = $this->listRepo->getUserLists($userId, $tenantId, true);
        }

        $data = [
            'myLists' => $myLists,
            'isLoggedIn' => $userId > 0,
        ];

        $layout = $this->resolveLayout($request);
        $html = $this->view->render('plugin.media::collections/index', $data, $layout);

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=utf-8'], $html);
    }

    public function collectionDetail(Psr7Request $request): Psr7Response
    {
        $id = (int)($request->getAttribute('id') ?? 0);
        $list = $this->listRepo->findById($id);
        if ($list === null) {
            $html = $this->view->render('errors/404', [
                'message' => __('media.errors.list_not_found'),
            ], $this->resolveLayout($request));
            return new Psr7Response(404, ['Content-Type' => 'text/html; charset=utf-8'], $html);
        }

        $viewer = $_SESSION['user'] ?? null;
        $viewerId = $viewer !== null ? (int)$viewer['id'] : 0;
        $viewerRoleId = $viewer !== null ? (int)$viewer['role_id'] : null;

        if (!$this->policyService->canViewCustomList($viewerId, $viewerRoleId, $list)) {
            $html = $this->view->render('errors/404', [
                'message' => __('media.errors.list_not_found'),
            ], $this->resolveLayout($request));
            return new Psr7Response(404, ['Content-Type' => 'text/html; charset=utf-8'], $html);
        }

        $items = $this->listRepo->getListItems($id);
        $isOwner = $viewerId === $list->getUserId();

        $author = null;
        if ($this->userRepo !== null) {
            $author = $this->userRepo->find($list->getUserId());
        }

        $card = null;
        if ($this->discoveryRepo !== null) {
            $card = $this->discoveryRepo->findCard('collection', $id, $viewerId, $viewerRoleId, (string)($request->getAttribute('tenant_id') ?? 'default'));
        }

        $data = [
            'list' => $list,
            'items' => $items,
            'isOwner' => $isOwner,
            'author' => $author,
            'card' => $card,
            'isLoggedIn' => $viewerId > 0,
            'currentUser' => $viewer,
        ];

        $layout = $this->resolveLayout($request);
        $html = $this->view->render('plugin.media::collections/show', $data, $layout);

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=utf-8'], $html);
    }

    private function resolveLayout(Psr7Request $request): ?string
    {
        $isHtmx = (bool)$request->getAttribute('is_htmx', false);
        $isBoosted = (bool)$request->getAttribute('is_boosted', false);

        return ($isHtmx && !$isBoosted) ? null : 'layouts/main';
    }
}
