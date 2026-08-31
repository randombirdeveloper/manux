<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Contracts\BackupManagerInterface;
use App\Form\FormBuilder;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Security\SuperAdminGuard;
use App\Table\TableBuilder;
use App\View\TemplateEngine;

class AdminBackupController
{
    private TemplateEngine $view;
    private Translator $translator;
    private BackupManagerInterface $backupManager;

    public function __construct(?TemplateEngine $view = null, ?Translator $translator = null, ?BackupManagerInterface $backupManager = null)
    {
        $this->view = $view ?? app(TemplateEngine::class);
        $this->translator = $translator ?? app(Translator::class);
        $this->backupManager = $backupManager ?? app(BackupManagerInterface::class);
    }

    private function checkSuperAdmin(): ?Psr7Response
    {
        $userId = isset($_SESSION['user_id']) ? (int)$_SESSION['user_id'] : 1;
        if (!SuperAdminGuard::isSuperAdmin($userId)) {
            return new Psr7Response(403, ['Content-Type' => 'text/html; charset=UTF-8'], "<div class='p-6 text-rose-400 font-bold'>" . htmlspecialchars($this->translator->trans('admin.modules.backups.superadmin_required'), ENT_QUOTES, 'UTF-8') . "</div>");
        }
        return null;
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $authError = $this->checkSuperAdmin();
        if ($authError !== null) {
            return $authError;
        }

        $files = $this->backupManager->listBackups();

        $totalBackups = count($files);
        $totalSizeBytes = array_sum(array_map(fn($f) => (int)($f['size'] ?? 0), $files));
        $formattedTotalSize = $totalSizeBytes > 1048576 ? round($totalSizeBytes / 1048576, 2) . ' MB' : round($totalSizeBytes / 1024, 2) . ' KB';
        $latestBackup = !empty($files) ? ($files[0]['created_at'] ?? 'Mevcut') : 'Yok';

        $tableBuilder = TableBuilder::create()
            ->addStatCard('Toplam Yedek', $totalBackups, 'fa-database', 'brand')
            ->addStatCard('Toplam Boyut', $formattedTotalSize, 'fa-hard-drive', 'emerald')
            ->addStatCard('Son Yedekleme', $latestBackup, 'fa-clock', 'purple')
            ->addColumn('name', $this->translator->trans('admin.modules.backups.file_name'), function($val) {
                return "<span class='text-white font-mono text-xs font-bold'><i class='fa-solid fa-file-zipper text-brand-500 mr-2'></i>" . htmlspecialchars((string)$val) . "</span>";
            })
            ->addColumn('size', $this->translator->trans('admin.modules.backups.file_size'), function($val) {
                return "<span class='text-dark-muted font-mono text-xs'>" . htmlspecialchars((string)($val['size_formatted'] ?? $val)) . "</span>";
            }, 'center')
            ->addColumn('created_at', $this->translator->trans('admin.common.date'), function($val) {
                return "<span class='text-dark-muted font-mono text-xs'>" . htmlspecialchars((string)$val) . "</span>";
            }, 'center')
            ->addColumn('actions', $this->translator->trans('admin.common.actions'), function($val, $row) {
                $filename = (string)($row['filename'] ?? ($row['name'] ?? ''));
                $delRoute = route('admin.backups.delete', ['file' => urlencode($filename)]);
                $downRoute = route('admin.backups.download', ['file' => urlencode($filename)]);
                $confirmDel = htmlspecialchars($this->translator->trans('admin.modules.backups.confirm_delete'));
                $delLabel = htmlspecialchars($this->translator->trans('admin.common.delete'));
                $downLabel = htmlspecialchars($this->translator->trans('admin.common.download'));

                return "<div class='flex items-center justify-end gap-2'>
                    <a href='{$downRoute}' class='px-3 py-1.5 rounded-lg text-xs font-semibold bg-brand-600/20 hover:bg-brand-600 text-brand-400 hover:text-white transition-all no-underline'>{$downLabel}</a>
                    <form action='{$delRoute}' method='POST' class='inline' data-confirm='{$confirmDel}' " . confirmation_dataset($delRoute, 'DELETE') . ">
                        <button type='submit' class='px-3 py-1.5 rounded-lg text-xs font-semibold bg-rose-600/20 hover:bg-rose-600 text-rose-400 hover:text-white transition-all'>{$delLabel}</button>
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

        $scheduleSettings = $this->backupManager->getScheduleSettings();

        $scheduleOptions = [
            'off' => $this->translator->trans('admin.modules.backups.schedule_off'),
            'daily' => $this->translator->trans('admin.modules.backups.schedule_daily'),
            'weekly' => $this->translator->trans('admin.modules.backups.schedule_weekly'),
        ];

        $scheduleForm = FormBuilder::create(route('admin.backups.schedule'), 'POST')
            ->setSubmitLabel($this->translator->trans('admin.common.save'))
            ->select('backup_auto_schedule', $scheduleOptions, [
                'label' => $this->translator->trans('admin.modules.backups.auto_schedule'),
                'value' => (string)$scheduleSettings['schedule'],
            ])
            ->number('backup_retention_days', [
                'label' => $this->translator->trans('admin.modules.backups.retention_days'),
                'value' => (string)$scheduleSettings['retention_days'],
                'help' => $this->translator->trans('admin.modules.backups.retention_days_help'),
            ])
            ->toggle('backup_auto_include_uploads', [
                'label' => $this->translator->trans('admin.modules.backups.include_uploads'),
                'checked' => !empty($scheduleSettings['include_uploads']),
            ]);

        $html = $this->view->render('admin/backups/index', [
            'pageTitle' => $this->translator->trans('admin.modules.backups.title'),
            'activeRoute' => 'backups',
            'tableHtml' => $tableBuilder->render(),
            'scheduleFormHtml' => $scheduleForm->render(),
            'scheduleSettings' => $scheduleSettings,
            'backupUrl' => route('admin.backups.store'),
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function add(Psr7Request $request): Psr7Response
    {
        $authError = $this->checkSuperAdmin();
        if ($authError !== null) {
            return $authError;
        }

        return $this->index($request);
    }

    public function store(Psr7Request $request): Psr7Response
    {
        $authError = $this->checkSuperAdmin();
        if ($authError !== null) {
            return $authError;
        }

        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        $includeUploads = !empty($body['include_uploads']);
        $this->backupManager->createDatabaseBackup($includeUploads);

        return new Psr7Response(302, ['Location' => route('admin.backups')]);
    }

    public function updateSchedule(Psr7Request $request): Psr7Response
    {
        $authError = $this->checkSuperAdmin();
        if ($authError !== null) {
            return $authError;
        }

        $body = is_array($request->getParsedBody()) ? $request->getParsedBody() : [];
        $schedule = (string)($body['backup_auto_schedule'] ?? 'off');
        $retentionDays = max(1, (int)($body['backup_retention_days'] ?? 30));
        $includeUploads = !empty($body['backup_auto_include_uploads']);

        $this->backupManager->updateScheduleSettings($schedule, $retentionDays, $includeUploads);

        return new Psr7Response(302, ['Location' => route('admin.backups')]);
    }

    public function download(Psr7Request $request, string $file): Psr7Response
    {
        $authError = $this->checkSuperAdmin();
        if ($authError !== null) {
            return $authError;
        }

        $decoded = urldecode($file);
        $path = $this->backupManager->getBackupPath($decoded);

        if ($path === null || !file_exists($path)) {
            return new Psr7Response(404, ['Content-Type' => 'text/plain'], 'Backup file not found');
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
        $authError = $this->checkSuperAdmin();
        if ($authError !== null) {
            return $authError;
        }

        $decoded = urldecode($file);
        $this->backupManager->deleteBackup($decoded);
        return new Psr7Response(302, ['Location' => route('admin.backups')]);
    }
}

