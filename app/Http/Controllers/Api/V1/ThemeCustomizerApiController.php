<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\View\ThemeCustomizer;
use App\View\ThemeManager;

class ThemeCustomizerApiController extends ApiController
{
    private ThemeCustomizer $customizer;
    private ThemeManager $manager;

    public function __construct(?ThemeCustomizer $customizer = null, ?ThemeManager $manager = null)
    {
        $this->customizer = $customizer ?? new ThemeCustomizer();
        $this->manager = $manager ?? new ThemeManager();
    }

    public function availableThemes(Psr7Request $request): Psr7Response
    {
        return $this->jsonResponse($this->manager->getAvailableThemes());
    }

    public function getCustomizations(Psr7Request $request): Psr7Response
    {
        $theme = $request->getAttribute('theme') ?? $this->manager->getActiveTheme();
        $data = $this->customizer->getCustomizations($theme);
        $css = $this->customizer->generateCustomCss($theme);

        return $this->jsonResponse([
            'theme' => $theme,
            'customizations' => $data,
            'css' => $css,
        ]);
    }

    public function saveCustomizations(Psr7Request $request): Psr7Response
    {
        $data = json_decode((string)$request->getBody(), true) ?? [];
        $theme = $data['theme'] ?? $this->manager->getActiveTheme();
        $custom = $data['customizations'] ?? [];

        $this->customizer->saveBatch($theme, $custom);
        $css = $this->customizer->generateCustomCss($theme);

        return $this->jsonResponse([
            'theme' => $theme,
            'css' => $css,
            'message' => __('messages.success'),
        ]);
    }

    public function reset(Psr7Request $request): Psr7Response
    {
        $data = json_decode((string)$request->getBody(), true) ?? [];
        $theme = $data['theme'] ?? $this->manager->getActiveTheme();

        $this->customizer->resetCustomizations($theme);
        return $this->jsonResponse(['theme' => $theme, 'status' => 'reset']);
    }
}

