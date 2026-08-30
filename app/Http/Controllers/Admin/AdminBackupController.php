<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Contracts\BackupManagerInterface;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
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
        $this->backupManager = $backupManager ?? (function_exists('app') && app()->has(BackupManagerInterface::class) ? app(BackupManagerInterface::class) : new class implements BackupManagerInterface {
            public function listBackups(): array { return []; }
            public function createDatabaseBackup(bool $includeUploads = false): array { return ['filename' => 'backup.sql', 'size' => '0 KB', 'created_at' => date('Y-m-d H:i:s')]; }
            public function restoreBackup(string $filename): bool { return true; }
            public function deleteBackup(string $filename): bool { return true; }
            public function getBackupPath(string $filename): ?string { return null; }
        });
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $files = $this->backupManager->listBackups();

        $tableBuilder = TableBuilder::create()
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

        $html = $this->view->render('admin/backups/index', [
            'pageTitle' => $this->translator->trans('admin.modules.backups.title'),
            'activeRoute' => 'backups',
            'tableHtml' => $tableBuilder->render(),
            'backupUrl' => route('admin.backups.store'),
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function add(Psr7Request $request): Psr7Response
    {
        return $this->index($request);
    }

    public function store(Psr7Request $request): Psr7Response
    {
        $this->backupManager->createDatabaseBackup(false);
        return new Psr7Response(302, ['Location' => route('admin.backups')]);
    }

    public function download(Psr7Request $request, string $file): Psr7Response
    {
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
        $decoded = urldecode($file);
        $this->backupManager->deleteBackup($decoded);
        return new Psr7Response(302, ['Location' => route('admin.backups')]);
    }
}
