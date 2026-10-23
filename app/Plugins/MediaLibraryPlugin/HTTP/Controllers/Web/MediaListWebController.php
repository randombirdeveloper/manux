<?php

declare(strict_types=1);

namespace App\Plugins\MediaLibraryPlugin\HTTP\Controllers\Web;

use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Plugins\MediaLibraryPlugin\Application\DTOs\MediaListDiscoveryFilters;
use App\Plugins\MediaLibraryPlugin\Application\Services\MediaPolicyService;
use App\Plugins\MediaLibraryPlugin\Domain\Repositories\MediaListDiscoveryRepositoryInterface;
use App\View\TemplateEngine;

class MediaListWebController
{
    public function __construct(
        private TemplateEngine $view,
        private MediaListDiscoveryRepositoryInterface $discoveryRepo,
        private MediaPolicyService $policyService
    ) {
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $viewer = $_SESSION['user'] ?? null;
        $viewerId = $viewer !== null ? (int)$viewer['id'] : 0;
        $viewerRoleId = $viewer !== null ? (int)$viewer['role_id'] : null;
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');

        $params = $request->getQueryParams();
        $filters = MediaListDiscoveryFilters::fromArray($params);

        $paginated = $this->discoveryRepo->paginate($filters, $viewerId, $viewerRoleId, $tenantId);

        $isHtmx = (bool)$request->getAttribute('is_htmx', false) || $request->getHeaderLine('HX-Request') === 'true';
        $isBoosted = (bool)$request->getAttribute('is_boosted', false) || $request->getHeaderLine('HX-Boosted') === 'true';
        $isHistoryRestore = (bool)$request->getAttribute('is_history_restore', false)
            || $request->getHeaderLine('HX-History-Restore-Request') === 'true';

        $data = [
            'paginated' => $paginated,
            'filters' => $filters,
            'isLoggedIn' => $viewerId > 0,
            'currentUser' => $viewer,
            'noindex' => $filters->getPage() > 1 || $filters->hasActiveFilters(),
        ];

        if ($isHtmx && !$isBoosted && !$isHistoryRestore) {
            $html = $this->view->render('plugin.media::lists/partials/grid', $data, null);
        } else {
            $layout = $this->resolveLayout($request);
            $html = $this->view->render('plugin.media::lists/index', $data, $layout);
        }

        return new Psr7Response(200, [
            'Content-Type' => 'text/html; charset=utf-8',
            'Vary' => 'HX-Request, HX-Boosted, HX-History-Restore-Request, X-Requested-With',
        ], $html);
    }

    public function mine(Psr7Request $request): Psr7Response
    {
        $viewer = $_SESSION['user'] ?? null;
        if ($viewer === null) {
            $loginUrl = function_exists('route')
                ? route('login', ['return_to' => '/lists/mine'])
                : '/login?return_to=' . urlencode('/lists/mine');
            return new Psr7Response(302, ['Location' => $loginUrl]);
        }

        $viewerId = (int)$viewer['id'];
        $viewerRoleId = (int)$viewer['role_id'];
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');

        $params = $request->getQueryParams();
        $filters = MediaListDiscoveryFilters::fromArray($params);

        $paginated = $this->discoveryRepo->getUserLists($viewerId, $filters, $viewerId, $viewerRoleId, $tenantId);

        $isHtmx = (bool)$request->getAttribute('is_htmx', false) || $request->getHeaderLine('HX-Request') === 'true';
        $isBoosted = (bool)$request->getAttribute('is_boosted', false) || $request->getHeaderLine('HX-Boosted') === 'true';
        $isHistoryRestore = (bool)$request->getAttribute('is_history_restore', false)
            || $request->getHeaderLine('HX-History-Restore-Request') === 'true';

        $data = [
            'paginated' => $paginated,
            'filters' => $filters,
            'isLoggedIn' => true,
            'currentUser' => $viewer,
            'noindex' => true,
        ];

        if ($isHtmx && !$isBoosted && !$isHistoryRestore) {
            $html = $this->view->render('plugin.media::lists/partials/grid', $data, null);
        } else {
            $layout = $this->resolveLayout($request);
            $html = $this->view->render('plugin.media::lists/mine', $data, $layout);
        }

        return new Psr7Response(200, [
            'Content-Type' => 'text/html; charset=utf-8',
            'Vary' => 'HX-Request, HX-Boosted, HX-History-Restore-Request, X-Requested-With',
        ], $html);
    }

    public function redirectCollections(Psr7Request $request): Psr7Response
    {
        $viewer = $_SESSION['user'] ?? null;
        $target = $viewer !== null ? '/lists/mine?kind=collection' : '/lists?kind=collection';

        return new Psr7Response(302, ['Location' => $target]);
    }

    public function redirectTierLists(Psr7Request $request): Psr7Response
    {
        $tierActive = extension_active('tierlist');

        $target = $tierActive ? '/lists?kind=tier' : '/lists';

        return new Psr7Response(302, ['Location' => $target]);
    }

    private function resolveLayout(Psr7Request $request): ?string
    {
        $isHistoryRestore = (bool)$request->getAttribute('is_history_restore', false)
            || $request->getHeaderLine('HX-History-Restore-Request') === 'true';
        if ($isHistoryRestore) {
            return 'layouts/main';
        }

        $isHtmx = (bool)$request->getAttribute('is_htmx', false) || $request->getHeaderLine('HX-Request') === 'true';
        $isBoosted = (bool)$request->getAttribute('is_boosted', false) || $request->getHeaderLine('HX-Boosted') === 'true';

        return ($isHtmx && !$isBoosted) ? null : 'layouts/main';
    }
}
