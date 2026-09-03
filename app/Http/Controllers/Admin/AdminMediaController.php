<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Admin\Media\MediaAdminService;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Http\Responders\AdminResponder;
use App\I18n\Translator;
use App\Table\TableBuilder;

class AdminMediaController extends AbstractAdminController
{
    public function __construct(
        private readonly MediaAdminService $mediaService,
        AdminResponder $responder,
        Translator $translator
    ) {
        parent::__construct($responder, $translator);
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $accept = $request->getHeaderLine('Accept');
        $files = $this->mediaService->getMediaFiles();
        $totalSize = $this->mediaService->getTotalSizeBytes();
        $formattedTotalSize = $this->mediaService->formatBytes($totalSize);

        if (str_contains($accept, 'application/json')) {
            return $this->json([
                'success' => true,
                'data' => [
                    'total_files' => count($files),
                    'total_size' => $formattedTotalSize,
                    'files' => $files,
                ],
                'total_files' => count($files),
                'total_size' => $formattedTotalSize,
                'files' => $files,
            ]);
        }

        $tableBuilder = TableBuilder::create()
            ->addColumn('preview', $this->trans('admin.modules.media.preview'), function ($val, $row) {
                $url = htmlspecialchars((string)($row['url'] ?? ''), ENT_QUOTES, 'UTF-8');
                $isImg = (bool)($row['is_image'] ?? false);
                if ($isImg) {
                    return "<img src='{$url}' alt='' class='w-9 h-9 rounded-lg object-cover border border-dark-border bg-dark-bg'>";
                }
                return "<div class='w-9 h-9 rounded-lg flex items-center justify-center bg-dark-bg border border-dark-border text-dark-muted'><i class='fa-solid fa-file text-xs'></i></div>";
            }, 'center')
            ->addColumn('name', $this->trans('admin.modules.media.file_name'), function ($val) {
                return "<span class='font-mono text-xs text-white font-medium'>" . htmlspecialchars((string)$val, ENT_QUOTES, 'UTF-8') . "</span>";
            })
            ->addColumn('mime', $this->trans('admin.modules.media.file_type'), function ($val) {
                return "<span class='text-xs text-dark-muted'>" . htmlspecialchars((string)$val, ENT_QUOTES, 'UTF-8') . "</span>";
            })
            ->addColumn('size', $this->trans('admin.modules.media.file_size'), function ($val) {
                return "<span class='font-mono text-xs text-brand-400 font-semibold'>" . htmlspecialchars((string)$val, ENT_QUOTES, 'UTF-8') . "</span>";
            })
            ->addColumn('date', $this->trans('admin.modules.media.uploaded_at'), function ($val) {
                return "<span class='font-mono text-xs text-dark-muted'>" . htmlspecialchars((string)$val, ENT_QUOTES, 'UTF-8') . "</span>";
            })
            ->addColumn('actions', $this->trans('admin.common.actions'), function ($val, $row) {
                $deleteUrl = route('admin.media.delete');
                $deleteLabel = htmlspecialchars($this->trans('admin.common.delete'), ENT_QUOTES, 'UTF-8');
                $confirmMsg = htmlspecialchars($this->trans('admin.modules.media.confirm_delete'), ENT_QUOTES, 'UTF-8');
                $fileName = htmlspecialchars((string)($row['name'] ?? ''), ENT_QUOTES, 'UTF-8');

                return "<form action='{$deleteUrl}' method='POST' class='inline' data-confirm='{$confirmMsg}' " . confirmation_dataset($deleteUrl, 'DELETE') . ">" . csrf_field() . "
                    <input type='hidden' name='file' value='{$fileName}'>
                    <button type='submit' class='px-3 py-1.5 rounded-lg text-xs font-semibold bg-rose-600/20 hover:bg-rose-600 text-rose-400 hover:text-white transition-all cursor-pointer'>
                        <i class='fa-solid fa-trash mr-1'></i>{$deleteLabel}
                    </button>
                </form>";
            }, 'right')
            ->setRows($files);

        return $this->render('admin/media/index', [
            'pageTitle' => $this->trans('admin.modules.media.title'),
            'activeRoute' => 'media',
            'tableHtml' => $tableBuilder->render(),
            'totalFiles' => count($files),
            'totalSize' => $formattedTotalSize,
        ]);
    }

    public function delete(Psr7Request $request): Psr7Response
    {
        $body = $this->getRequestBody($request);
        $file = trim((string)($body['file'] ?? ''));
        $this->mediaService->deleteFile($file);
        $this->flashSuccess($this->trans('admin.common.success'));

        return $this->redirect(route('admin.media'));
    }

    public function cleanOrphans(Psr7Request $request): Psr7Response
    {
        $deletedCount = $this->mediaService->cleanOrphans();
        $this->flashSuccess($this->trans('admin.modules.media.clean_success', ['count' => (string)$deletedCount]));

        return $this->redirect(route('admin.media'));
    }
}
