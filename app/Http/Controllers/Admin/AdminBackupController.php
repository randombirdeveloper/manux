<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Table\TableBuilder;
use App\View\TemplateEngine;

class AdminBackupController
{
    private TemplateEngine $view;
    private Translator $translator;
    private string $backupDir;

    public function __construct(?TemplateEngine $view = null, ?Translator $translator = null)
    {
        $this->view = $view ?? app(TemplateEngine::class);
        $this->translator = $translator ?? app(Translator::class);
        $this->backupDir = dirname(__DIR__, 3) . '/storage/backups';
        if (!is_dir($this->backupDir)) {
            @mkdir($this->backupDir, 0775, true);
        }
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $files = [];
        if (is_dir($this->backupDir)) {
            $scanned = scandir($this->backupDir) ?: [];
            foreach ($scanned as $f) {
                if ($f !== '.' && $f !== '..' && is_file($this->backupDir . '/' . $f)) {
                    $path = $this->backupDir . '/' . $f;
                    $files[] = [
                        'id' => $f,
                        'name' => $f,
                        'size' => round(filesize($path) / 1024, 2) . ' KB',
                        'created_at' => date('Y-m-d H:i:s', (int)filemtime($path)),
                    ];
                }
            }
        }

        $tableBuilder = TableBuilder::create()
            ->addColumn('name', $this->translator->trans('admin.modules.backups.file_name'), function($val) {
                return "<span class='text-white font-mono text-xs font-bold'><i class='fa-solid fa-file-zipper text-brand-500 mr-2'></i>" . htmlspecialchars((string)$val) . "</span>";
            })
            ->addColumn('size', $this->translator->trans('admin.modules.backups.file_size'), function($val) {
                return "<span class='text-dark-muted font-mono text-xs'>" . htmlspecialchars((string)$val) . "</span>";
            }, 'center')
            ->addColumn('created_at', $this->translator->trans('admin.common.date'), function($val) {
                return "<span class='text-dark-muted font-mono text-xs'>" . htmlspecialchars((string)$val) . "</span>";
            }, 'center')
            ->addColumn('actions', $this->translator->trans('admin.common.actions'), function($val, $row) {
                $delRoute = route('admin.backups.delete', ['file' => urlencode($row['name'])]);
                $downRoute = route('admin.backups.download', ['file' => urlencode($row['name'])]);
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
            $tableBuilder->addRow($row);
        }

        $html = $this->view->render('admin/backups/index', [
            'pageTitle' => $this->translator->trans('admin.modules.backups.title'),
            'activeRoute' => 'backups',
            'tableHtml' => $tableBuilder->render(),
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function add(Psr7Request $request): Psr7Response
    {
        $html = $this->view->render('admin/backups/add', [
            'pageTitle' => $this->translator->trans('admin.modules.backups.create_backup'),
            'activeRoute' => 'backups',
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function store(Psr7Request $request): Psr7Response
    {
        $backupName = 'backup_' . date('Y_m_d_His') . '.sql';
        $targetFile = $this->backupDir . '/' . $backupName;
        @file_put_contents($targetFile, "-- Manux Forum Database Backup\n-- Date: " . date('Y-m-d H:i:s') . "\n");

        return new Psr7Response(302, ['Location' => route('admin.backups')]);
    }

    public function download(Psr7Request $request, string $file): Psr7Response
    {
        $fileName = basename(urldecode($file));
        $filePath = $this->backupDir . '/' . $fileName;

        if (file_exists($filePath)) {
            $content = file_get_contents($filePath);
            return new Psr7Response(200, [
                'Content-Type' => 'application/octet-stream',
                'Content-Disposition' => 'attachment; filename="' . $fileName . '"',
            ], (string)$content);
        }

        return new Psr7Response(302, ['Location' => route('admin.backups')]);
    }

    public function destroy(Psr7Request $request, string $file): Psr7Response
    {
        $fileName = basename(urldecode($file));
        $filePath = $this->backupDir . '/' . $fileName;
        if (file_exists($filePath)) {
            @unlink($filePath);
        }
        return new Psr7Response(302, ['Location' => route('admin.backups')]);
    }
}
