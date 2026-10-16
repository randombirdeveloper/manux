<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\View\Theme\ThemeHookEngine;
use App\View\Theme\ThemePackageInstaller;
use App\View\Theme\ThemePresetManager;
use App\View\ThemeManager;

class ThemeEngineApiController extends ApiController
{
    private ThemePresetManager $presetManager;
    private ThemePackageInstaller $installer;
    private ThemeManager $themeManager;

    public function __construct(
        ?ThemePresetManager $presetManager = null,
        ?ThemePackageInstaller $installer = null,
        ?ThemeManager $themeManager = null,
        private readonly ?\App\Application\Admin\Themes\ThemeAdminService $themeAdminService = null
    ) {
        $this->presetManager = $presetManager ?? app(ThemePresetManager::class);
        $this->installer = $installer ?? app(ThemePackageInstaller::class);
        $this->themeManager = $themeManager ?? app(ThemeManager::class);
    }

    public function getInstaller(): ThemePackageInstaller
    {
        return $this->installer;
    }

    public function presets(Psr7Request $request): Psr7Response
    {
        return $this->jsonResponse($this->presetManager->getAvailablePresets());
    }

    public function applyPreset(Psr7Request $request): Psr7Response
    {
        $data = json_decode((string)$request->getBody(), true) ?? [];
        $preset = $data['preset'] ?? '';
        $theme = $data['theme'] ?? $this->themeManager->getActiveTheme();

        if (empty($preset)) {
            return $this->jsonError(__('validation.required', ['field' => __('validation.fields.preset')]), 422);
        }

        $applied = $this->presetManager->applyPreset($theme, $preset);
        if (!$applied) {
            return $this->jsonError(__('theme.preset_not_found', ['preset' => $preset]), 404);
        }

        return $this->jsonResponse([
            'message' => __('theme.preset_applied', ['preset' => $preset]),
            'theme' => $theme,
            'preset' => $preset,
        ]);
    }

    public function switchTheme(Psr7Request $request): Psr7Response
    {
        $data = json_decode((string)$request->getBody(), true) ?? [];
        $theme = $data['theme'] ?? '';

        if (empty($theme)) {
            return $this->jsonError(__('validation.required', ['field' => __('validation.fields.theme')]), 422);
        }

        if ($this->themeAdminService !== null) {
            $this->themeAdminService->activateTheme((string)$theme);
        } else {
            $this->themeManager->setActiveTheme((string)$theme);
        }
        return $this->jsonResponse([
            'message' => __('messages.success'),
            'active_theme' => $this->themeManager->getActiveTheme(),
        ]);
    }
}
