<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Admin\Backups\BackupAdminService;
use App\Form\FormBuilder;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Http\Responders\AdminResponder;
use App\I18n\Translator;
use App\Security\SuperAdminGuard;
use App\Table\TableBuilder;

class AdminBackupController extends AbstractAdminController
{
    public function __construct(
        private readonly BackupAdminService $backupService,
        AdminResponder $responder,
        Translator $translator
    ) {
        parent::__construct($responder, $translator);
    }

    private function checkSuperAdmin(Psr7Request $request): ?Psr7Response
    {
        $userId = $this->getAuthenticatedUserId($request);
        $roleId = $this->getAuthenticatedRoleId($request);
        if (!SuperAdminGuard::isSuperAdmin($userId, $roleId)) {
            return $this->responder->html('admin/errors/403', [
                'pageTitle' => $this->trans('admin.modules.backups.superadmin_required'),
                'errorMessage' => $this->trans('admin.modules.backups.superadmin_required'),
            ], 403);
        }
        return null;
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $authError = $this->checkSuperAdmin($request);
        if ($authError !== null) {
            return $authError;
        }

        $files = $this->backupService->listBackups();

        $totalBackups = count($files);
        $totalSizeBytes = array_sum(array_map(fn ($f) => (int)($f['size'] ?? 0), $files));
        $formattedTotalSize = $totalSizeBytes > 1048576 ? round($totalSizeBytes / 1048576, 2) . ' MB' : round($totalSizeBytes / 1024, 2) . ' KB';
        $latestBackup = !empty($files) ? ($files[0]['created_at'] ?? $this->trans('admin.common.active')) : $this->trans('admin.modules.backups.none');

        $tableBuilder = TableBuilder::create()
            ->enablePagination(25, (int)($request->getQueryParams()['page'] ?? 1), $totalBackups)
            ->addStatCard($this->trans('admin.modules.backups.total_backups'), $totalBackups, 'fa-database', 'brand')
            ->addStatCard($this->trans('admin.modules.backups.total_size'), $formattedTotalSize, 'fa-hard-drive', 'emerald')
            ->addStatCard($this->trans('admin.modules.backups.last_backup'), $latestBackup, 'fa-clock', 'purple')
            ->addColumn('name', $this->trans('admin.modules.backups.file_name'), function ($val) {
                return "<span class='text-white font-mono text-xs font-bold'><i class='fa-solid fa-file-zipper text-brand-500 mr-2'></i>" . sanitize((string)$val) . "</span>";
            })
            ->addColumn('size', $this->trans('admin.modules.backups.file_size'), function ($val) {
                return "<span class='text-dark-muted font-mono text-xs'>" . sanitize((string)($val['size_formatted'] ?? $val)) . "</span>";
            }, 'center')
            ->addColumn('created_at', $this->trans('admin.common.date'), function ($val) {
                return "<span class='text-dark-muted font-mono text-xs'>" . sanitize((string)$val) . "</span>";
            }, 'center')
            ->addColumn('actions', $this->trans('admin.common.actions'), function ($val, $row) {
                $filename = (string)($row['filename'] ?? ($row['name'] ?? ''));
                $delRoute = route('admin.backups.delete', ['file' => urlencode($filename)]);
                $downRoute = route('admin.backups.download', ['file' => urlencode($filename)]);
                $confirmDel = sanitize($this->trans('admin.modules.backups.confirm_delete'));
                $delLabel = sanitize($this->trans('admin.common.delete'));
                $downLabel = sanitize($this->trans('admin.common.download'));

                return "<div class='admin-table-actions flex items-center justify-end gap-2'>
                    <a href='{$downRoute}' class='admin-btn admin-btn--secondary'>{$downLabel}</a>
                    <form action='{$delRoute}' method='POST' class='inline' data-confirm='{$confirmDel}' " . confirmation_dataset($delRoute, 'DELETE') . ">" . csrf_field() . "
                        <button type='submit' class='admin-btn admin-btn--danger'>{$delLabel}</button>
                    </form>
                </div>";
            }, 'right');

        foreach ($files as $row) {
            $tableBuilder->addRow([
                'name' => $row['filename'] ?? $row['name'],
                'size' => $row['size_formatted'] ?? $row['size'],
                'created_at' => $row['created_at'],
                'filename' => $row['filename'] ?? $row['name'],
            ]);
        }

        $scheduleSettings = $this->backupService->getScheduleSettings();

        $scheduleOptions = [
            'off' => $this->trans('admin.modules.backups.schedule_off'),
            'daily' => $this->trans('admin.modules.backups.schedule_daily'),
            'weekly' => $this->trans('admin.modules.backups.schedule_weekly'),
        ];

        $scheduleForm = FormBuilder::create(route('admin.backups.schedule'), 'POST')
            ->setSubmitLabel($this->trans('admin.common.save'))
            ->select('backup_auto_schedule', $scheduleOptions, [
                'label' => $this->trans('admin.modules.backups.auto_schedule'),
                'value' => (string)$scheduleSettings['schedule'],
            ])
            ->number('backup_retention_days', [
                'label' => $this->trans('admin.modules.backups.retention_days'),
                'value' => (string)$scheduleSettings['retention_days'],
                'help' => $this->trans('admin.modules.backups.retention_days_help'),
            ])
            ->toggle('backup_auto_include_uploads', [
                'label' => $this->trans('admin.modules.backups.include_uploads'),
                'checked' => !empty($scheduleSettings['include_uploads']),
            ]);

        return $this->render('admin/backups/index', [
            'pageTitle' => $this->trans('admin.modules.backups.title'),
            'activeRoute' => 'backups',
            'tableHtml' => $tableBuilder->render(),
            'scheduleFormHtml' => $scheduleForm->render(),
            'scheduleSettings' => $scheduleSettings,
            'backupUrl' => route('admin.backups.store'),
        ]);
    }

    public function add(Psr7Request $request): Psr7Response
    {
        $authError = $this->checkSuperAdmin($request);
        if ($authError !== null) {
            return $authError;
        }

        return $this->index($request);
    }

    public function store(Psr7Request $request): Psr7Response
    {
        $authError = $this->checkSuperAdmin($request);
        if ($authError !== null) {
            return $authError;
        }

        $body = $this->getRequestBody($request);
        $includeUploads = !empty($body['include_uploads']);
        $this->backupService->createDatabaseBackup($includeUploads);
        $this->flashSuccess($this->trans('admin.common.success'));

        return $this->redirect(route('admin.backups'));
    }

    public function updateSchedule(Psr7Request $request): Psr7Response
    {
        $authError = $this->checkSuperAdmin($request);
        if ($authError !== null) {
            return $authError;
        }

        $body = $this->getRequestBody($request);
        $schedule = (string)($body['backup_auto_schedule'] ?? 'off');
        $retentionDays = max(1, (int)($body['backup_retention_days'] ?? 30));
        $includeUploads = !empty($body['backup_auto_include_uploads']);

        $this->backupService->updateScheduleSettings($schedule, $retentionDays, $includeUploads);
        $this->flashSuccess($this->trans('admin.common.success'));

        return $this->redirect(route('admin.backups'));
    }

    public function download(Psr7Request $request, string $file): Psr7Response
    {
        $authError = $this->checkSuperAdmin($request);
        if ($authError !== null) {
            return $authError;
        }

        $decoded = urldecode($file);
        $path = $this->backupService->getBackupPath($decoded);

        if ($path === null || !file_exists($path)) {
            return $this->responder->html('admin/errors/404', [
                'pageTitle' => $this->trans('admin.login.not_found_title'),
            ], 404);
        }

        $content = (string)file_get_contents($path);
        return new Psr7Response(200, [
            'Content-Type' => 'application/octet-stream',
            'Content-Disposition' => 'attachment; filename="' . basename($path) . '"',
            'Content-Length' => (string)filesize($path),
        ], $content);
    }

    public function destroy(Psr7Request $request, string $file): Psr7Response
    {
        $authError = $this->checkSuperAdmin($request);
        if ($authError !== null) {
            return $authError;
        }

        $decoded = urldecode($file);
        $this->backupService->deleteBackup($decoded);
        $this->flashSuccess($this->trans('admin.common.success'));

        return $this->redirect(route('admin.backups'));
    }
}
