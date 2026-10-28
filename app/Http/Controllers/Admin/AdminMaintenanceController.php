<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Contracts\MaintenanceManagerInterface;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Http\Responders\AdminResponder;
use App\I18n\Translator;
use DateTimeImmutable;
use DateTimeZone;
use Throwable;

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
        $config = $this->maintenanceManager->getMaintenanceConfig();
        $posters = $this->maintenanceManager->getPosters();

        if (str_contains($accept, 'application/json')) {
            return $this->json([
                'config' => $config,
                'posters' => $posters,
                'maintenance_active' => (bool)($config['mode'] ?? false),
                'maintenance_message' => (string)($config['message'] ?? ''),
                'allowed_ips' => (string)($config['allowed_ips'] ?? ''),
            ]);
        }

        return $this->render('admin/maintenance/index', [
            'pageTitle' => $this->trans('admin.modules.maintenance.title'),
            'activeRoute' => 'maintenance',
            'config' => $config,
            'posters' => $posters,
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
        $title = trim((string)($body['maintenance_title'] ?? ''));
        $message = trim((string)($body['maintenance_message'] ?? ''));
        $allowedIps = trim((string)($body['maintenance_allowed_ips'] ?? ''));
        $startAt = trim((string)($body['maintenance_start_at'] ?? ''));
        $estimatedEndAt = trim((string)($body['maintenance_estimated_end_at'] ?? ''));
        $overlayOpacity = isset($body['maintenance_overlay_opacity']) ? (float)$body['maintenance_overlay_opacity'] : 0.82;
        $animationSpeed = (string)($body['maintenance_animation_speed'] ?? 'normal');
        $sakuraEnabled = !empty($body['maintenance_sakura_enabled']);

        if ($startAt !== '' && $estimatedEndAt !== '') {
            try {
                $dtStart = new DateTimeImmutable($startAt, new DateTimeZone('UTC'));
                $dtEnd = new DateTimeImmutable($estimatedEndAt, new DateTimeZone('UTC'));
                if ($dtEnd < $dtStart) {
                    $this->flashError($this->trans('admin.modules.maintenance.invalid_date_range'));
                    return $this->redirect(route('admin.maintenance'));
                }
            } catch (Throwable $e) {
                error_log($e->getMessage());
                $this->flashError($this->trans('admin.modules.maintenance.invalid_date_range'));
                return $this->redirect(route('admin.maintenance'));
            }
        }

        $this->maintenanceManager->updateMaintenanceConfig([
            'mode' => $enable,
            'title' => $title,
            'message' => $message,
            'allowed_ips' => $allowedIps,
            'start_at' => $startAt !== '' ? $startAt : null,
            'estimated_end_at' => $estimatedEndAt !== '' ? $estimatedEndAt : null,
            'overlay_opacity' => $overlayOpacity,
            'animation_speed' => $animationSpeed,
            'sakura_enabled' => $sakuraEnabled,
        ]);

        $this->flashSuccess($this->trans('admin.modules.maintenance.maintenance_updated'));

        return $this->redirect(route('admin.maintenance'));
    }

    public function uploadPoster(Psr7Request $request): Psr7Response
    {
        $tempPath = $this->resolveUploadedFile($request);
        if ($tempPath === '' || !is_file($tempPath)) {
            $this->flashError($this->trans('admin.modules.maintenance.invalid_image'));
            return $this->redirect(route('admin.maintenance'));
        }

        try {
            $this->maintenanceManager->uploadPoster($tempPath, 'poster.webp');
            $this->flashSuccess($this->trans('admin.modules.maintenance.poster_uploaded'));
        } catch (Throwable $e) {
            $this->flashError($e->getMessage());
        } finally {
            if (str_contains($tempPath, sys_get_temp_dir()) && is_file($tempPath)) {
                @unlink($tempPath);
            }
        }

        return $this->redirect(route('admin.maintenance'));
    }

    public function deletePoster(Psr7Request $request): Psr7Response
    {
        $body = $this->getRequestBody($request);
        $poster = (string)($body['poster'] ?? '');

        if ($poster !== '') {
            $this->maintenanceManager->deletePoster($poster);
            $this->flashSuccess($this->trans('admin.modules.maintenance.poster_deleted'));
        }

        return $this->redirect(route('admin.maintenance'));
    }

    public function resetPosters(Psr7Request $request): Psr7Response
    {
        $this->maintenanceManager->resetPosters();
        $this->flashSuccess($this->trans('admin.modules.maintenance.posters_reset'));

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

    private function resolveUploadedFile(Psr7Request $request): string
    {
        $files = $request->getUploadedFiles();
        if (isset($files['file']) && is_object($files['file'])) {
            $file = $files['file'];
            if (method_exists($file, 'getError') && $file->getError() === UPLOAD_ERR_OK) {
                $tmp = tempnam(sys_get_temp_dir(), 'poster_');
                if (method_exists($file, 'moveTo') && $tmp !== false) {
                    $file->moveTo($tmp);
                    return $tmp;
                }
            }
        }

        if (isset($_FILES['file']['tmp_name']) && is_uploaded_file($_FILES['file']['tmp_name'])) {
            $tmp = tempnam(sys_get_temp_dir(), 'poster_');
            if ($tmp !== false) {
                move_uploaded_file($_FILES['file']['tmp_name'], $tmp);
                return $tmp;
            }
        }

        return '';
    }
}
