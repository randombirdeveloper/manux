<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Contracts\MaintenanceManagerInterface;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Http\Responders\AdminResponder;
use App\I18n\Translator;

class AdminMaintenanceController extends AbstractAdminController
{
    public function __construct(
        private readonly MaintenanceManagerInterface $maintenanceManager,
        AdminResponder $responder,
        Translator $translator
    ) {
        parent::__construct($responder, $translator);
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $accept = $request->getHeaderLine('Accept');
        $maintenanceActive = $this->maintenanceManager->isMaintenanceActive();
        $maintenanceMessage = $this->maintenanceManager->getMaintenanceMessage();
        $allowedIps = $this->maintenanceManager->getAllowedIps();

        if (str_contains($accept, 'application/json')) {
            return $this->json([
                'maintenance_active' => $maintenanceActive,
                'maintenance_message' => $maintenanceMessage,
                'allowed_ips' => $allowedIps,
            ]);
        }

        return $this->render('admin/maintenance/index', [
            'pageTitle' => $this->trans('admin.modules.maintenance.title'),
            'activeRoute' => 'maintenance',
            'maintenanceActive' => $maintenanceActive,
            'maintenanceMessage' => $maintenanceMessage,
            'allowedIps' => $allowedIps,
        ]);
    }

    public function clearCache(Psr7Request $request): Psr7Response
    {
        $this->maintenanceManager->clearCache();
        $this->flashSuccess($this->trans('admin.modules.maintenance.cache_cleared'));

        return $this->redirect(route('admin.maintenance'));
    }

    public function toggleMaintenance(Psr7Request $request): Psr7Response
    {
        $body = $this->getRequestBody($request);

        $enable = !empty($body['maintenance_mode']);
        $message = trim((string)($body['maintenance_message'] ?? ''));
        $allowedIps = trim((string)($body['maintenance_allowed_ips'] ?? ''));

        $this->maintenanceManager->updateMaintenance($enable, $message, $allowedIps);
        $this->flashSuccess($this->trans('admin.modules.maintenance.maintenance_updated'));

        return $this->redirect(route('admin.maintenance'));
    }

    public function optimizeDb(Psr7Request $request): Psr7Response
    {
        $this->maintenanceManager->optimizeDatabase();
        $this->flashSuccess($this->trans('admin.modules.maintenance.db_optimized'));

        return $this->redirect(route('admin.maintenance'));
    }

    public function pruneData(Psr7Request $request): Psr7Response
    {
        $body = $this->getRequestBody($request);
        $type = (string)($body['type'] ?? 'audit_logs');

        $this->maintenanceManager->pruneData($type);
        $this->flashSuccess($this->trans('admin.modules.maintenance.prune_success'));

        return $this->redirect(route('admin.maintenance'));
    }
}
