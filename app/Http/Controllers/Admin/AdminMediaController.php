<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Contracts\MediaManagerInterface;
use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\I18n\Translator;
use App\Table\TableBuilder;
use App\View\TemplateEngine;

class AdminMediaController extends ApiController
{
    private TemplateEngine $view;
    private Translator $translator;
    private MediaManagerInterface $mediaManager;

    public function __construct(
        ?TemplateEngine $view = null,
        ?Translator $translator = null,
        ?MediaManagerInterface $mediaManager = null
    ) {
        $this->view = $view ?? app(TemplateEngine::class);
        $this->translator = $translator ?? app(Translator::class);
        $this->mediaManager = $mediaManager ?? app(MediaManagerInterface::class);
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $accept = $request->getHeaderLine('Accept');
        $files = $this->mediaManager->getMediaFiles();
        $totalSize = array_sum(array_column($files, 'bytes'));

        if (str_contains($accept, 'application/json')) {
            return $this->jsonResponse([
                'total_files' => count($files),
                'total_size' => $this->formatBytes($totalSize),
                'files' => $files,
            ]);
        }

        $tableBuilder = TableBuilder::create()
            ->addColumn('preview', $this->translator->trans('admin.modules.media.preview'), function ($val, $row) {
                $url = htmlspecialchars((string)($row['url'] ?? ''), ENT_QUOTES, 'UTF-8');
                $isImg = (bool)($row['is_image'] ?? false);
                if ($isImg) {
                    return "<img src='{$url}' alt='' class='w-9 h-9 rounded-lg object-cover border border-dark-border bg-dark-bg'>";
                }
                return "<div class='w-9 h-9 rounded-lg flex items-center justify-center bg-dark-bg border border-dark-border text-dark-muted'><i class='fa-solid fa-file text-xs'></i></div>";
            }, 'center')
            ->addColumn('name', $this->translator->trans('admin.modules.media.file_name'), function ($val) {
                return "<span class='font-mono text-xs text-white font-medium'>" . htmlspecialchars((string)$val, ENT_QUOTES, 'UTF-8') . "</span>";
            })
            ->addColumn('mime', $this->translator->trans('admin.modules.media.file_type'), function ($val) {
                return "<span class='text-xs text-dark-muted'>" . htmlspecialchars((string)$val, ENT_QUOTES, 'UTF-8') . "</span>";
            })
            ->addColumn('size', $this->translator->trans('admin.modules.media.file_size'), function ($val) {
                return "<span class='font-mono text-xs text-brand-400 font-semibold'>" . htmlspecialchars((string)$val, ENT_QUOTES, 'UTF-8') . "</span>";
            })
            ->addColumn('date', $this->translator->trans('admin.modules.media.uploaded_at'), function ($val) {
                return "<span class='font-mono text-xs text-dark-muted'>" . htmlspecialchars((string)$val, ENT_QUOTES, 'UTF-8') . "</span>";
            })
            ->addColumn('actions', $this->translator->trans('admin.common.actions'), function ($val, $row) {
                $deleteUrl = route('admin.media.delete');
                $deleteLabel = htmlspecialchars($this->translator->trans('admin.common.delete'), ENT_QUOTES, 'UTF-8');
                $confirmMsg = htmlspecialchars($this->translator->trans('admin.modules.media.confirm_delete'), ENT_QUOTES, 'UTF-8');
                $fileName = htmlspecialchars((string)($row['name'] ?? ''), ENT_QUOTES, 'UTF-8');

                return "<form action='{$deleteUrl}' method='POST' class='inline' data-confirm='{$confirmMsg}' " . confirmation_dataset($deleteUrl, 'DELETE') . ">
                    <input type='hidden' name='file' value='{$fileName}'>
                    <button type='submit' class='px-3 py-1.5 rounded-lg text-xs font-semibold bg-rose-600/20 hover:bg-rose-600 text-rose-400 hover:text-white transition-all cursor-pointer'>
                        <i class='fa-solid fa-trash mr-1'></i>{$deleteLabel}
                    </button>
                </form>";
            }, 'right')
            ->setRows($files);

        $html = $this->view->render('admin/media/index', [
            'pageTitle' => $this->translator->trans('admin.modules.media.title'),
            'activeRoute' => 'media',
            'tableHtml' => $tableBuilder->render(),
            'totalFiles' => count($files),
            'totalSize' => $this->formatBytes($totalSize),
        ], 'layouts/admin');

        return new Psr7Response(200, ['Content-Type' => 'text/html; charset=UTF-8'], $html);
    }

    public function delete(Psr7Request $request): Psr7Response
    {
        $body = $request->getParsedBody();
        if (!is_array($body)) {
            $raw = json_decode((string)$request->getBody(), true);
            $body = is_array($raw) ? $raw : [];
        }

        $file = trim((string)($body['file'] ?? ''));
        if ($file !== '') {
            $this->mediaManager->deleteFile($file);
        }

        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }
        $_SESSION['flash_success'] = $this->translator->trans('admin.common.success');

        return new Psr7Response(302, ['Location' => route('admin.media')]);
    }

    public function cleanOrphans(Psr7Request $request): Psr7Response
    {
        $deletedCount = $this->mediaManager->cleanOrphans();

        if (session_status() === PHP_SESSION_NONE) {
            @session_start();
        }
        $_SESSION['flash_success'] = $this->translator->trans('admin.modules.media.clean_success', ['count' => $deletedCount]);

        return new Psr7Response(302, ['Location' => route('admin.media')]);
    }

    private function formatBytes(int $bytes): string
    {
        $units = ['B', 'KB', 'MB', 'GB'];
        $i = 0;
        $val = (float)$bytes;
        while ($val >= 1024 && $i < count($units) - 1) {
            $val /= 1024;
            $i++;
        }
        return round($val, 2) . ' ' . $units[$i];
    }
}
