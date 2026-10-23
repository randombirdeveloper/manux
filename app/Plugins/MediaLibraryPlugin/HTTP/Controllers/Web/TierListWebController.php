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

        return $this->renderHtml($request, 'plugin.media::tierlists/index', [
            'publicTierLists' => $this->tierListRepo->getPublicTierLists($tenantId, 1, 20),
            'myTierLists' => $userId > 0 ? $this->tierListRepo->getUserTierLists($userId, $tenantId, true) : [],
            'isLoggedIn' => $userId > 0,
        ]);
    }

    public function show(Psr7Request $request): Psr7Response
    {
        $rawParam = trim((string)($request->getAttribute('id') ?? ''));
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');

        $tierList = null;
        if ($rawParam !== '') {
            if (ctype_digit($rawParam) && (int)$rawParam > 0) {
                $tierList = $this->tierListRepo->findById((int)$rawParam) ?? $this->tierListRepo->findBySlug($rawParam, null, $tenantId);
            } else {
                $tierList = $this->tierListRepo->findBySlug($rawParam, null, $tenantId);
                if ($tierList === null && preg_match('/^(\d+)-/', $rawParam, $matches)) {
                    $tierList = $this->tierListRepo->findById((int)$matches[1]);
                }
            }
        }

        if ($tierList === null) {
            return $this->missingResponse($request, 'media.errors.tier_list_not_found', 'messages.content_missing_desc', 'tierlist');
        }

        $viewer = $_SESSION['user'] ?? null;
        $viewerId = $viewer !== null ? (int)$viewer['id'] : 0;
        $viewerRoleId = $viewer !== null ? (int)$viewer['role_id'] : null;

        if (!$this->policyService->canViewTierList($viewerId, $viewerRoleId, $tierList)) {
            return $this->missingResponse($request, 'media.errors.tier_list_not_found', 'messages.content_missing_desc', 'tierlist');
        }

        $tierListId = (int)$tierList->getId();
        $author = $this->userRepo?->find($tierList->getUserId());
        if ($author !== null && !empty($author->avatar) && class_exists(\App\Config\UploadPathConfig::class)) {
            $author->avatar = \App\Config\UploadPathConfig::getAvatarUrl((string)$author->avatar);
        }

        return $this->renderHtml($request, 'plugin.media::tierlists/show', [
            'tierList' => $tierList,
            'populatedTiers' => $this->populateTierItems($tierList->getTiers()),
            'isOwner' => $viewerId === $tierList->getUserId(),
            'author' => $author,
            'card' => $this->discoveryRepo?->findCard('tier', $tierListId, $viewerId, $viewerRoleId, $tenantId),
            'isLoggedIn' => $viewerId > 0,
            'currentUser' => $viewer,
        ]);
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
                return $this->missingResponse($request, 'media.errors.tier_list_not_found', 'messages.content_missing_desc', 'tierlist');
            }
            if (!$this->policyService->canManageTierList((int)$user['id'], (int)$user['role_id'], $tierList)) {
                return $this->missingResponse($request, 'errors.forbidden', 'media.errors.unauthorized', 'tierlist', 403);
            }
        }

        $templateId = (int)($request->getQueryParams()['template_id'] ?? 0);
        $template = ($templateId > 0 && $tierList === null) ? $this->templateRepo->findById($templateId) : null;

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

        return $this->renderHtml($request, 'plugin.media::tierlists/editor', [
            'tierList' => $tierList,
            'template' => $template,
            'populatedTiers' => $this->populateTierItems($tiers),
        ]);
    }

    public function templates(Psr7Request $request): Psr7Response
    {
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $params = $request->getQueryParams();
        $page = max(1, (int)($params['page'] ?? 1));
        $perPage = 20;

        $templates = $this->templateRepo->getCatalog($tenantId, $page, $perPage, $params);
        $total = $this->templateRepo->countCatalog($tenantId, $params);

        return $this->renderHtml($request, 'plugin.media::templates/catalog', [
            'templates' => $templates,
            'total' => $total,
            'page' => $page,
            'totalPages' => max(1, (int)ceil($total / $perPage)),
            'filters' => $params,
        ]);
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
                return $this->missingResponse($request, 'media.errors.template_not_found', 'messages.content_missing_desc', 'template');
            }
            if (!$this->policyService->canManageTierTemplate((int)$user['id'], (int)$user['role_id'], $template)) {
                return $this->missingResponse($request, 'errors.forbidden', 'media.errors.unauthorized', 'template', 403);
            }
        }

        return $this->renderHtml($request, 'plugin.media::templates/editor', ['template' => $template]);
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

        $mediaItemsById = [];
        foreach (array_unique(array_filter($itemIds)) as $id) {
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

        return ['rows' => $populatedRows, 'pool' => $populatedPool];
    }

    private function renderHtml(Psr7Request $request, string $template, array $data, int $status = 200): Psr7Response
    {
        $html = $this->view->render($template, $data, $this->resolveLayout($request));
        return new Psr7Response($status, ['Content-Type' => 'text/html; charset=utf-8'], $html);
    }

    private function missingResponse(Psr7Request $request, string $titleKey, string $messageKey, string $contentType, int $status = 404): Psr7Response
    {
        return $this->renderHtml($request, 'errors/content-missing', [
            'title' => __($titleKey),
            'message' => __($messageKey),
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
