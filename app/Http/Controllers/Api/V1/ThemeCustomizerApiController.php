<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Application\Contracts\ThemeCustomizationRepositoryInterface;
use App\View\ThemeManager;

class ThemeCustomizerApiController extends ApiController
{
    private ThemeCustomizationRepositoryInterface $customizer;
    private ThemeManager $manager;

    public function __construct(?ThemeCustomizationRepositoryInterface $customizer = null, ?ThemeManager $manager = null)
    {
        $this->customizer = $customizer ?? app(ThemeCustomizationRepositoryInterface::class);
        $this->manager = $manager ?? app(ThemeManager::class);
    }

    public function availableThemes(Psr7Request $request): Psr7Response
    {
        return $this->jsonResponse($this->manager->getAvailableThemes());
    }

    public function getCustomizations(Psr7Request $request): Psr7Response
    {
        $theme = $request->getAttribute('theme') ?? $this->manager->getActiveTheme();
        $tenant = $this->tenantId($request);
        $data = $this->customizer->getCustomizations($theme, $tenant);
        $css = $this->customizer->generateCustomCss($theme, $tenant);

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

        $tenant = $this->tenantId($request);
        $this->customizer->saveBatch($theme, $custom, $tenant);
        $css = $this->customizer->generateCustomCss($theme, $tenant);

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

        $this->customizer->resetCustomizations($theme, $this->tenantId($request));
        return $this->jsonResponse(['theme' => $theme, 'status' => 'reset']);
    }

    private function tenantId(Psr7Request $request): string
    {
        return (string)$request->getAttribute('tenant_id', 'default');
    }
}
