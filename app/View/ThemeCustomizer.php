<?php

declare(strict_types=1);

namespace App\View;

use App\Application\Contracts\ThemeCustomizationRepositoryInterface as ApplicationThemeCustomizationRepositoryInterface;
use App\Modules\Experience\Domain\Repository\ThemeCustomizationRepositoryInterface;

class ThemeCustomizer implements ThemeCustomizationRepositoryInterface, ApplicationThemeCustomizationRepositoryInterface
{
    private ThemeCustomizationRepositoryInterface $repository;

    public function __construct(?ThemeCustomizationRepositoryInterface $repository = null)
    {
        if ($repository !== null) {
            $this->repository = $repository;
        } elseif (function_exists('app') && app()->has(ThemeCustomizationRepositoryInterface::class)) {
            $this->repository = app(ThemeCustomizationRepositoryInterface::class);
        } elseif (function_exists('app') && app()->has(ApplicationThemeCustomizationRepositoryInterface::class)) {
            $this->repository = app(ApplicationThemeCustomizationRepositoryInterface::class);
        } else {
            $this->repository = new class implements ThemeCustomizationRepositoryInterface {
                public function getCustomizations(string $themeName, string $tenantId = 'default'): array { return []; }
                public function saveCustomization(string $themeName, string $section, string $key, string $value, string $tenantId = 'default'): bool { return false; }
                public function saveBatch(string $themeName, array $customizations, string $tenantId = 'default'): void {}
                public function generateCustomCss(string $themeName, string $tenantId = 'default'): string { return ''; }
                public function resetCustomizations(string $themeName, string $tenantId = 'default'): bool { return false; }
            };
        }
    }

    public function getCustomizations(string $themeName, string $tenantId = 'default'): array
    {
        return $this->repository->getCustomizations($themeName, $tenantId);
    }

    public function saveCustomization(string $themeName, string $section, string $key, string $value, string $tenantId = 'default'): bool
    {
        return $this->repository->saveCustomization($themeName, $section, $key, $value, $tenantId);
    }

    public function saveBatch(string $themeName, array $customizations, string $tenantId = 'default'): void
    {
        $this->repository->saveBatch($themeName, $customizations, $tenantId);
    }

    public function generateCustomCss(string $themeName, string $tenantId = 'default'): string
    {
        return $this->repository->generateCustomCss($themeName, $tenantId);
    }

    public function resetCustomizations(string $themeName, string $tenantId = 'default'): bool
    {
        return $this->repository->resetCustomizations($themeName, $tenantId);
    }
}
