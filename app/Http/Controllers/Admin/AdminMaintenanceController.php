<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Contracts\MaintenanceManagerInterface;
use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\View\TemplateEngine;

class AdminMaintenanceController extends ApiController
{
    private TemplateEngine $view;
    private Translator $translator;
    private MaintenanceManagerInterface $maintenanceManager;

    public function __construct(
        ?TemplateEngine $view = null,
        ?Translator $translator = null,
        ?MaintenanceManagerInterface $maintenanceManager = null
    ) {
        $this->view = $view ?? app(TemplateEngine::class);
        $this->translator = $translator ?? app(Translator::class);
        $this->maintenanceManager = $maintenanceManager ?? app(MaintenanceManagerInterface::class);
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $accept = $request->getHeaderLine('Accept');
        $maintenanceActive = $this->maintenanceManager->isMaintenanceActive();
        $maintenanceMessage = $this->maintenanceManager->getMaintenanceMessage();
        $allowedIps = $this->maintenanceManager->getAllowedIps();

        if (str_contains($accept, 'application/json')) {
            return $this->jsonResponse([
                'maintenance_active' => $maintenanceActive,
                'maintenance_message' => $maintenanceMessage,
                'allowed_ips' => $allowedIps,
            ]);
        }

        $html = $this->view->render('admin/maintenance/index', [
            'pageTitle' => $this->translator->trans('admin.modules.maintenance.title'),
            'activeRoute' => 'maintenance',
            'maintenanceActive' => $maintenanceActive,
            'maintenanceMessage' => $maintenanceMessage,
            'allowedIps' => $allowedIps,
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function clearCache(Psr7Request $request): Psr7Response
    {
        $this->maintenanceManager->clearCache();

        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }
        $_SESSION['flash_success'] = $this->translator->trans('admin.modules.maintenance.cache_cleared');

        return new Psr7Response(302, ['Location' => route('admin.maintenance')]);
    }

    public function toggleMaintenance(Psr7Request $request): Psr7Response
    {
        $body = $request->getParsedBody();
        if (!is_array($body)) {
            $raw = json_decode((string)$request->getBody(), true);
            $body = is_array($raw) ? $raw : [];
        }

        $enable = !empty($body['maintenance_mode']);
        $message = trim((string)($body['maintenance_message'] ?? ''));
        $allowedIps = trim((string)($body['maintenance_allowed_ips'] ?? ''));

        $this->maintenanceManager->updateMaintenance($enable, $message, $allowedIps);

        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }
        $_SESSION['flash_success'] = $this->translator->trans('admin.modules.maintenance.maintenance_updated');

        return new Psr7Response(302, ['Location' => route('admin.maintenance')]);
    }

    public function optimizeDb(Psr7Request $request): Psr7Response
    {
        $this->maintenanceManager->optimizeDatabase();

        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }
        $_SESSION['flash_success'] = $this->translator->trans('admin.modules.maintenance.db_optimized');

        return new Psr7Response(302, ['Location' => route('admin.maintenance')]);
    }

    public function pruneData(Psr7Request $request): Psr7Response
    {
        $body = $request->getParsedBody();
        if (!is_array($body)) {
            $raw = json_decode((string)$request->getBody(), true);
            $body = is_array($raw) ? $raw : [];
        }

        $type = (string)($body['type'] ?? 'audit_logs');
        $this->maintenanceManager->pruneData($type);

        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }
        $_SESSION['flash_success'] = $this->translator->trans('admin.modules.maintenance.prune_success');

        return new Psr7Response(302, ['Location' => route('admin.maintenance')]);
    }
}
