<?php

declare(strict_types=1);

namespace App\Plugins\MediaLibraryPlugin\HTTP\Controllers\Web;

use App\Core\Container;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface;
use App\Plugins\MediaLibraryPlugin\Application\Services\MediaPolicyService;
use App\Plugins\MediaLibraryPlugin\Domain\Repositories\MediaItemRepositoryInterface;
use App\Plugins\MediaLibraryPlugin\Domain\Repositories\MediaListDiscoveryRepositoryInterface;
use App\Plugins\MediaLibraryPlugin\Domain\Repositories\MediaTierListRepositoryInterface;
use App\Plugins\MediaLibraryPlugin\Domain\Repositories\MediaTierTemplateRepositoryInterface;
use App\View\TemplateEngine;

class TierListWebController
{
    public function __construct(
        private TemplateEngine $view,
        private MediaTierListRepositoryInterface $tierListRepo,
        private MediaTierTemplateRepositoryInterface $templateRepo,
        private MediaItemRepositoryInterface $itemRepo,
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

    public function index(Psr7Request $request): Psr7Response
    {
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $user = $_SESSION['user'] ?? null;
        $userId = $user !== null ? (int)$user['id'] : 0;

        $publicTierLists = $this->tierListRepo->getPublicTierLists($tenantId, 1, 20);
        $myTierLists = $userId > 0 ? $this->tierListRepo->getUserTierLists($userId, $tenantId, true) : [];

        $data = [
            'publicTierLists' => $publicTierLists,
            'myTierLists' => $myTierLists,
            'isLoggedIn' => $userId > 0,
        ];

        $layout = $this->resolveLayout($request);
        $html = $this->view->render('plugin.media::tierlists/index', $data, $layout);

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=utf-8'], $html);
    }

    public function show(Psr7Request $request): Psr7Response
    {
        $id = (int)($request->getAttribute('id') ?? 0);
        $tierList = $this->tierListRepo->findById($id);
        if ($tierList === null) {
            $html = $this->view->render('errors/content-missing', [
                'title' => __('messages.not_found_404'),
                'message' => __('media.errors.tier_list_not_found'),
                'contentType' => 'tierlist',
            ], $this->resolveLayout($request));
            return new Psr7Response(404, ['Content-Type' => 'text/html; charset=utf-8'], $html);
        }

        $viewer = $_SESSION['user'] ?? null;
        $viewerId = $viewer !== null ? (int)$viewer['id'] : 0;
        $viewerRoleId = $viewer !== null ? (int)$viewer['role_id'] : null;

        if (!$this->policyService->canViewTierList($viewerId, $viewerRoleId, $tierList)) {
            $html = $this->view->render('errors/content-missing', [
                'title' => __('errors.forbidden'),
                'message' => __('auth.forbidden'),
                'contentType' => 'tierlist',
            ], $this->resolveLayout($request));
            return new Psr7Response(403, ['Content-Type' => 'text/html; charset=utf-8'], $html);
        }

        $populatedTiers = $this->populateTierItems($tierList->getTiers());
        $isOwner = $viewerId === $tierList->getUserId();

        $author = null;
        if ($this->userRepo !== null) {
            $author = $this->userRepo->find($tierList->getUserId());
        }

        $card = null;
        if ($this->discoveryRepo !== null) {
            $card = $this->discoveryRepo->findCard('tier', $id, $viewerId, $viewerRoleId, (string)($request->getAttribute('tenant_id') ?? 'default'));
        }

        $data = [
            'tierList' => $tierList,
            'populatedTiers' => $populatedTiers,
            'isOwner' => $isOwner,
            'author' => $author,
            'card' => $card,
            'isLoggedIn' => $viewerId > 0,
            'currentUser' => $viewer,
        ];

        $layout = $this->resolveLayout($request);
        $html = $this->view->render('plugin.media::tierlists/show', $data, $layout);

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=utf-8'], $html);
    }

    public function editor(Psr7Request $request): Psr7Response
    {
        $user = $_SESSION['user'] ?? null;
        if ($user === null) {
            return new Psr7Response(302, ['Location' => route('login')]);
        }

        $id = (int)($request->getAttribute('id') ?? 0);
        $tierList = null;

        if ($id > 0) {
            $tierList = $this->tierListRepo->findById($id);
            if ($tierList === null) {
                $html = $this->view->render('errors/404', [
                    'message' => __('media.errors.tier_list_not_found'),
                ], $this->resolveLayout($request));
                return new Psr7Response(404, ['Content-Type' => 'text/html; charset=utf-8'], $html);
            }

            if (!$this->policyService->canManageTierList((int)$user['id'], (int)$user['role_id'], $tierList)) {
                $html = $this->view->render('errors/403', [
                    'message' => __('media.errors.unauthorized'),
                ], $this->resolveLayout($request));
                return new Psr7Response(403, ['Content-Type' => 'text/html; charset=utf-8'], $html);
            }
        }

        $templateId = (int)($request->getQueryParams()['template_id'] ?? 0);
        $template = null;
        if ($templateId > 0 && $tierList === null) {
            $template = $this->templateRepo->findById($templateId);
        }

        $tiers = $tierList !== null ? $tierList->getTiers() : ($template !== null ? [
            'rows' => $template->getDefaultTiers(),
            'pool' => $template->getEntryPool(),
        ] : [
            'rows' => [
                ['id' => 's', 'label' => 'media.tier.s', 'color' => '#ff7f7f', 'items' => []],
                ['id' => 'a', 'label' => 'media.tier.a', 'color' => '#ffbf7f', 'items' => []],
                ['id' => 'b', 'label' => 'media.tier.b', 'color' => '#ffff7f', 'items' => []],
                ['id' => 'c', 'label' => 'media.tier.c', 'color' => '#7fff7f', 'items' => []],
                ['id' => 'd', 'label' => 'media.tier.d', 'color' => '#7fbfff', 'items' => []],
            ],
            'pool' => [],
        ]);

        $populatedTiers = $this->populateTierItems($tiers);

        $data = [
            'tierList' => $tierList,
            'template' => $template,
            'populatedTiers' => $populatedTiers,
        ];

        $layout = $this->resolveLayout($request);
        $html = $this->view->render('plugin.media::tierlists/editor', $data, $layout);

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=utf-8'], $html);
    }

    public function templates(Psr7Request $request): Psr7Response
    {
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $params = $request->getQueryParams();
        $page = max(1, (int)($params['page'] ?? 1));
        $perPage = 20;

        $templates = $this->templateRepo->getCatalog($tenantId, $page, $perPage, $params);
        $total = $this->templateRepo->countCatalog($tenantId, $params);
        $totalPages = max(1, (int)ceil($total / $perPage));

        $data = [
            'templates' => $templates,
            'total' => $total,
            'page' => $page,
            'totalPages' => $totalPages,
            'filters' => $params,
        ];

        $layout = $this->resolveLayout($request);
        $html = $this->view->render('plugin.media::templates/catalog', $data, $layout);

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=utf-8'], $html);
    }

    public function templateEditor(Psr7Request $request): Psr7Response
    {
        $user = $_SESSION['user'] ?? null;
        if ($user === null) {
            return new Psr7Response(302, ['Location' => route('login')]);
        }

        $id = (int)($request->getAttribute('id') ?? 0);
        $template = null;

        if ($id > 0) {
            $template = $this->templateRepo->findById($id);
            if ($template === null) {
                $html = $this->view->render('errors/404', [
                    'message' => __('media.errors.template_not_found'),
                ], $this->resolveLayout($request));
                return new Psr7Response(404, ['Content-Type' => 'text/html; charset=utf-8'], $html);
            }

            if (!$this->policyService->canManageTierTemplate((int)$user['id'], (int)$user['role_id'], $template)) {
                $html = $this->view->render('errors/403', [
                    'message' => __('media.errors.unauthorized'),
                ], $this->resolveLayout($request));
                return new Psr7Response(403, ['Content-Type' => 'text/html; charset=utf-8'], $html);
            }
        }

        $data = [
            'template' => $template,
        ];

        $layout = $this->resolveLayout($request);
        $html = $this->view->render('plugin.media::templates/editor', $data, $layout);

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=utf-8'], $html);
    }

    private function populateTierItems(array $tiers): array
    {
        $itemIds = [];
        $rows = $tiers['rows'] ?? [];
        foreach ($rows as $row) {
            foreach ($row['items'] ?? [] as $itemId) {
                $itemIds[] = (int)$itemId;
            }
        }
        foreach ($tiers['pool'] ?? [] as $itemId) {
            $itemIds[] = (int)$itemId;
        }

        $itemIds = array_unique(array_filter($itemIds));
        $mediaItemsById = [];
        foreach ($itemIds as $id) {
            $item = $this->itemRepo->findById($id);
            if ($item !== null) {
                $mediaItemsById[$id] = $item;
            }
        }

        $populatedRows = [];
        foreach ($rows as $row) {
            $popItems = [];
            foreach ($row['items'] ?? [] as $itemId) {
                if (isset($mediaItemsById[(int)$itemId])) {
                    $popItems[] = $mediaItemsById[(int)$itemId];
                }
            }
            $row['populated_items'] = $popItems;
            $populatedRows[] = $row;
        }

        $populatedPool = [];
        foreach ($tiers['pool'] ?? [] as $itemId) {
            if (isset($mediaItemsById[(int)$itemId])) {
                $populatedPool[] = $mediaItemsById[(int)$itemId];
            }
        }

        return [
            'rows' => $populatedRows,
            'pool' => $populatedPool,
        ];
    }

    private function resolveLayout(Psr7Request $request): ?string
    {
        $isHtmx = (bool)$request->getAttribute('is_htmx', false);
        $isBoosted = (bool)$request->getAttribute('is_boosted', false);

        return ($isHtmx && !$isBoosted) ? null : 'layouts/main';
    }
}
