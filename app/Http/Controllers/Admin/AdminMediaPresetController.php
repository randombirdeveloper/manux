<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Services\MediaPresetService;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Http\Responders\AdminResponder;
use App\I18n\Translator;

class AdminMediaPresetController extends AbstractAdminController
{
    public function __construct(
        private readonly MediaPresetService $presetService,
        AdminResponder $responder,
        Translator $translator
    ) {
        parent::__construct($responder, $translator);
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $avatars = $this->presetService->getAllAvatars(null, false);
        $banners = $this->presetService->getAllBanners(null, false);

        return $this->render('admin/media/presets', [
            'pageTitle' => $this->trans('admin.modules.media.presets_title'),
            'activeRoute' => 'media.presets',
            'avatars' => $avatars,
            'banners' => $banners,
            'totalAvatars' => count($avatars),
            'totalBanners' => count($banners),
        ]);
    }

    public function store(Psr7Request $request): Psr7Response
    {
        $body = $this->getRequestBody($request);
        $type = (string)($body['type'] ?? 'avatar');
        $name = trim((string)($body['name'] ?? ($body['title'] ?? '')));
        $category = trim((string)($body['category'] ?? ''));
        $customSlug = trim((string)($body['slug'] ?? ''));
        $customSlug = $customSlug !== '' ? $customSlug : null;

        if ($name === '') {
            $this->flashError($this->trans('validation.required', ['field' => 'name']));
            return $this->redirect(route('admin.media.presets'));
        }

        $tempPath = $this->resolveUploadedFile($request);
        if ($tempPath === '' || !is_file($tempPath)) {
            $this->flashError($this->trans('validation.required', ['field' => 'file']));
            return $this->redirect(route('admin.media.presets'));
        }

        try {
            if ($type === 'banner') {
                $this->presetService->createBannerPreset($name, $category, $tempPath, $customSlug);
            } else {
                $this->presetService->createAvatarPreset($name, $category, $tempPath, $customSlug);
            }
            $this->flashSuccess($this->trans('admin.modules.media.preset_created'));
        } catch (\Throwable $e) {
            $this->flashError($e->getMessage());
        } finally {
            if (str_contains($tempPath, sys_get_temp_dir()) && is_file($tempPath)) {
                @unlink($tempPath);
            }
        }

        return $this->redirect(route('admin.media.presets'));
    }

    public function delete(Psr7Request $request): Psr7Response
    {
        $body = $this->getRequestBody($request);
        $id = (int)($body['id'] ?? 0);

        if ($id > 0 && $this->presetService->deletePreset($id)) {
            $this->flashSuccess($this->trans('admin.modules.media.preset_deleted'));
        } else {
            $this->flashError($this->trans('admin.common.error'));
        }

        return $this->redirect(route('admin.media.presets'));
    }

    public function toggle(Psr7Request $request): Psr7Response
    {
        $body = $this->getRequestBody($request);
        $id = (int)($body['id'] ?? 0);

        if ($id > 0 && $this->presetService->togglePreset($id)) {
            $this->flashSuccess($this->trans('admin.common.success'));
        } else {
            $this->flashError($this->trans('admin.common.error'));
        }

        return $this->redirect(route('admin.media.presets'));
    }

    private function resolveUploadedFile(Psr7Request $request): string
    {
        $files = $request->getUploadedFiles();
        if (isset($files['file']) && is_object($files['file'])) {
            $file = $files['file'];
            if (method_exists($file, 'getError') && $file->getError() === UPLOAD_ERR_OK) {
                $tmp = tempnam(sys_get_temp_dir(), 'preset_');
                if (method_exists($file, 'moveTo')) {
                    $file->moveTo($tmp);
                    return $tmp;
                }
            }
        }

        if (isset($_FILES['file']['tmp_name']) && is_uploaded_file($_FILES['file']['tmp_name'])) {
            $tmp = tempnam(sys_get_temp_dir(), 'preset_');
            move_uploaded_file($_FILES['file']['tmp_name'], $tmp);
            return $tmp;
        }

        return '';
    }
}
