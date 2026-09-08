<?php

declare(strict_types=1);

namespace App\Modules\Experience\Domain\Repository;

interface ThemeCustomizationRepositoryInterface
{
    public function getCustomizations(string $themeName, string $tenantId = 'default', ?string $scope = null): array;

    public function saveCustomization(string $themeName, string $section, string $key, string $value, string $tenantId = 'default', string $scope = 'tokens'): bool;

    public function saveBatch(string $themeName, array $customizations, string $tenantId = 'default', string $scope = 'tokens'): void;

    public function generateCustomCss(string $themeName, string $tenantId = 'default'): string;

    public function resetCustomizations(string $themeName, string $tenantId = 'default', ?string $scope = null): bool;
}
