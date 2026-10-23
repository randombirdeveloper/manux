<?php

declare(strict_types=1);

namespace App\Plugins\CookieConsentPlugin\Controllers;

use App\Http\Response;
use App\Plugins\CookieConsentPlugin\Domain\CookieConsentRepositoryInterface;
use App\Plugins\CookieConsentPlugin\Infrastructure\Persistence\PdoCookieConsentRepository;
use App\Plugins\CookieConsentPlugin\Services\CookieConsentService;
use App\View\TemplateEngine;
use Psr\Http\Message\ResponseInterface;
use Psr\Http\Message\ServerRequestInterface;

final class AdminCookieConsentController
{
    private CookieConsentRepositoryInterface $repository;
    private CookieConsentService $service;
    private TemplateEngine $view;

    public function __construct(
        ?CookieConsentRepositoryInterface $repository = null,
        ?CookieConsentService $service = null,
        ?TemplateEngine $view = null
    ) {
        $this->repository = $repository ?? new PdoCookieConsentRepository();
        $this->service = $service ?? new CookieConsentService($this->repository);
        $this->view = $view ?? new TemplateEngine();
    }

    public function index(ServerRequestInterface $request): ResponseInterface
    {
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $settings = $this->service->getSettings($tenantId);
        $stats = $this->repository->getConsentStats($tenantId);
        $logs = $this->repository->findRecentLogs($tenantId, 40, 0);

        $html = $this->view->render('plugin.cookie_consent::admin/index', [
            'settings' => $settings,
            'stats' => $stats,
            'logs' => $logs,
            'categories' => $this->service->getCategories(),
            'inventory' => $this->service->getCookieInventory(),
            'pageTitle' => (string)__('cookie_consent.admin_title'),
            'activeRoute' => 'cookie_consent',
        ], 'layouts/admin');

        return Response::html($html);
    }

    public function updateSettings(ServerRequestInterface $request): ResponseInterface
    {
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];

        $this->service->updateSettings($body, $tenantId);

        if ($request->getHeaderLine('X-Requested-With') === 'XMLHttpRequest') {
            return Response::json(['success' => true]);
        }

        return Response::redirect(route('admin.cookie_consent.index') . '?success=settings_saved');
    }

    public function purgeLogs(ServerRequestInterface $request): ResponseInterface
    {
        $tenantId = (string)($request->getAttribute('tenant_id') ?? 'default');
        $this->repository->purgeLogs($tenantId);

        if ($request->getHeaderLine('X-Requested-With') === 'XMLHttpRequest') {
            return Response::json(['success' => true]);
        }

        return Response::redirect(route('admin.cookie_consent.index') . '?success=logs_purged');
    }
}
