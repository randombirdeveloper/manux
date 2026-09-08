<?php

declare(strict_types=1);

namespace App\Modules\Experience\Domain\Repository;

interface TranslationOverrideRepositoryInterface
{
    public function getOverrides(string $locale, string $themeName = 'default', string $tenantId = 'default'): array;

    public function getOverride(string $locale, string $key, string $themeName = 'default', string $tenantId = 'default'): ?string;

    public function saveOverride(string $locale, string $key, string $value, string $themeName = 'default', string $tenantId = 'default', ?int $userId = null): bool;

    public function deleteOverride(string $locale, string $key, string $themeName = 'default', string $tenantId = 'default'): bool;

    public function resetOverrides(string $themeName = 'default', string $tenantId = 'default', ?string $locale = null): bool;
}
