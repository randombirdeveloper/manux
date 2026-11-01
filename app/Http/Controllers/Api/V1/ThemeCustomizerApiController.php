<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Psr7Request;
use App\Http\Psr7Response;
use App\Modules\Experience\Domain\Repository\ThemeCustomizationRepositoryInterface;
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
        $scope = isset($request->getQueryParams()['scope']) ? (string)$request->getQueryParams()['scope'] : null;

        if ($scope === 'experience_defaults') {
            $defaultsService = function_exists('app') && app()->has(\App\Modules\Experience\Application\Service\ThemeDefaultsService::class)
                ? app(\App\Modules\Experience\Application\Service\ThemeDefaultsService::class)
                : new \App\Modules\Experience\Application\Service\ThemeDefaultsService();
            $defaults = $defaultsService->getDefaults($theme, $tenant);
            return $this->jsonResponse([
                'theme' => $theme,
                'scope' => $scope,
                'defaults' => $defaults,
                'version' => $defaults['version'] ?? 1,
            ]);
        }

        $data = $this->customizer->getCustomizations($theme, $tenant, $scope);
        $css = $this->customizer->generateCustomCss($theme, $tenant);

        return $this->jsonResponse([
            'theme' => $theme,
            'scope' => $scope,
            'customizations' => $data,
            'css' => $css,
        ]);
    }

    public function saveCustomizations(Psr7Request $request): Psr7Response
    {
        $data = json_decode((string)$request->getBody(), true) ?? [];
        $theme = $data['theme'] ?? $this->manager->getActiveTheme();
        $scope = (string)($data['scope'] ?? ($request->getQueryParams()['scope'] ?? 'tokens'));
        $tenant = $this->tenantId($request);

        if ($scope === 'experience_defaults') {
            $defaultsService = function_exists('app') && app()->has(\App\Modules\Experience\Application\Service\ThemeDefaultsService::class)
                ? app(\App\Modules\Experience\Application\Service\ThemeDefaultsService::class)
                : new \App\Modules\Experience\Application\Service\ThemeDefaultsService();
            $expectedVersion = max(1, (int)($data['expected_version'] ?? $data['version'] ?? 1));
            $payload = (array)($data['defaults'] ?? $data['customizations'] ?? $data);
            $newVersion = $defaultsService->saveDefaults($theme, $payload, $tenant, $expectedVersion);
            return $this->jsonResponse([
                'theme' => $theme,
                'scope' => $scope,
                'version' => $newVersion,
                'message' => __('messages.success'),
            ]);
        }

        $custom = $data['customizations'] ?? [];
        $this->customizer->saveBatch($theme, $custom, $tenant, $scope);
        $css = $this->customizer->generateCustomCss($theme, $tenant);

        return $this->jsonResponse([
            'theme' => $theme,
            'scope' => $scope,
            'css' => $css,
            'message' => __('messages.success'),
        ]);
    }

    public function reset(Psr7Request $request): Psr7Response
    {
        $data = json_decode((string)$request->getBody(), true) ?? [];
        $theme = $data['theme'] ?? $this->manager->getActiveTheme();
        $scope = isset($data['scope']) ? (string)$data['scope'] : (isset($request->getQueryParams()['scope']) ? (string)$request->getQueryParams()['scope'] : null);

        $this->customizer->resetCustomizations($theme, $this->tenantId($request), $scope);
        return $this->jsonResponse(['theme' => $theme, 'scope' => $scope, 'status' => 'reset']);
    }

    private function tenantId(Psr7Request $request): string
    {
        return (string)$request->getAttribute('tenant_id', 'default');
    }
}
