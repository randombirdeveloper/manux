<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Application\Admin\Theme\AdminLoginAppearanceService;
use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Http\Responders\AdminResponder;
use App\I18n\Translator;

class AdminLoginAppearanceController extends AbstractAdminController
{
    public function __construct(
        private readonly AdminLoginAppearanceService $appearanceService,
        AdminResponder $responder,
        Translator $translator
    ) {
        parent::__construct($responder, $translator);
    }

    public function index(Psr7Request $request): Psr7Response
    {
        $config = $this->appearanceService->getConfig();
        $seedPosters = $this->appearanceService->getSeedPosters();
        if (empty($seedPosters)) {
            $seedPosters = $this->appearanceService->seedDefaultPosters();
        }
        $userPosters = $this->appearanceService->getUserPosters();

        return $this->render('admin/themes/login_appearance', [
            'pageTitle' => $this->trans('admin.login_appearance.title'),
            'config' => $config,
            'seedPosters' => $seedPosters,
            'userPosters' => $userPosters,
            'previewUrl' => route('admin.login_appearance.preview'),
        ]);
    }

    public function update(Psr7Request $request): Psr7Response
    {
        $body = $this->getRequestBody($request);
        $updatedConfig = $this->appearanceService->updateConfig($body);

        if ($this->isJsonRequest($request)) {
            return $this->json([
                'success' => true,
                'message' => $this->trans('admin.login_appearance.saved_success'),
                'config' => $updatedConfig->toArray(),
            ]);
        }

        $this->flashSuccess($this->trans('admin.login_appearance.saved_success'));
        return $this->redirectRoute('admin.login_appearance.index');
    }

    public function reset(Psr7Request $request): Psr7Response
    {
        $defaultConfig = $this->appearanceService->resetToDefaults();

        if ($this->isJsonRequest($request)) {
            return $this->json([
                'success' => true,
                'message' => $this->trans('admin.login_appearance.reset_success'),
                'config' => $defaultConfig->toArray(),
            ]);
        }

        $this->flashSuccess($this->trans('admin.login_appearance.reset_success'));
        return $this->redirectRoute('admin.login_appearance.index');
    }

    public function uploadPoster(Psr7Request $request): Psr7Response
    {
        $uploadedFiles = $request->getUploadedFiles();
        $file = $uploadedFiles['poster'] ?? ($_FILES['poster'] ?? null);

        if ($file === null) {
            return $this->json([
                'success' => false,
                'message' => $this->trans('admin.login_appearance.invalid_file'),
            ], 400);
        }

        try {
            $url = $this->appearanceService->saveUploadedPoster($file);
            return $this->json([
                'success' => true,
                'message' => $this->trans('admin.login_appearance.upload_success'),
                'url' => $url,
            ]);
        } catch (\InvalidArgumentException $e) {
            $msgKey = $e->getMessage() === 'FILE_TOO_LARGE'
                ? 'admin.login_appearance.file_too_large'
                : 'admin.login_appearance.invalid_file';

            return $this->json([
                'success' => false,
                'message' => $this->trans($msgKey),
            ], 400);
        } catch (\Throwable) {
            return $this->json([
                'success' => false,
                'message' => $this->trans('admin.login_appearance.invalid_file'),
            ], 500);
        }
    }

    public function deletePoster(Psr7Request $request): Psr7Response
    {
        $body = $this->getRequestBody($request);
        $url = (string)($body['url'] ?? '');

        if ($url === '') {
            return $this->json([
                'success' => false,
                'message' => $this->trans('admin.login_appearance.invalid_file'),
            ], 400);
        }

        $deleted = $this->appearanceService->deleteUserPoster($url);
        if (!$deleted) {
            return $this->json([
                'success' => false,
                'message' => $this->trans('admin.login_appearance.invalid_file'),
            ], 400);
        }

        $config = $this->appearanceService->getConfig();
        if (in_array($url, $config->activePosters, true)) {
            $newActive = array_values(array_filter($config->activePosters, fn (string $p): bool => $p !== $url));
            $data = $config->toArray();
            $data['active_posters'] = $newActive;
            $this->appearanceService->updateConfig($data);
        }

        return $this->json([
            'success' => true,
            'message' => $this->trans('admin.login_appearance.delete_success'),
        ]);
    }

    public function preview(Psr7Request $request): Psr7Response
    {
        return $this->responder->html('admin/login/index', [
            'pageTitle' => $this->trans('admin.login.title'),
            'error' => null,
            'isPreview' => true,
        ], 200, '');
    }

    private function isJsonRequest(Psr7Request $request): bool
    {
        $header = $request->getHeaderLine('X-Requested-With');
        if (strtolower($header) === 'xmlhttprequest') {
            return true;
        }

        $accept = $request->getHeaderLine('Accept');
        if (str_contains($accept, 'application/json')) {
            return true;
        }

        $contentType = $request->getHeaderLine('Content-Type');
        return str_contains($contentType, 'application/json');
    }
}
