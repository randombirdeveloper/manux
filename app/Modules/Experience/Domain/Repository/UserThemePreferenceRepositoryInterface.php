<?php

declare(strict_types=1);

namespace App\Modules\Experience\Domain\Repository;

interface UserThemePreferenceRepositoryInterface
{
    public function getPreferences(int $userId, string $tenantId = 'default', string $themeName = 'default'): array;

    public function savePreferences(int $userId, array $preferences, string $tenantId = 'default', string $themeName = 'default'): bool;

    public function resetPreferences(int $userId, string $tenantId = 'default', string $themeName = 'default'): bool;
}
