<?php

declare(strict_types=1);

namespace App\Modules\Experience\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Domain\Entities\UserThemePreference;
use App\Modules\Experience\Domain\Repository\UserThemePreferenceRepositoryInterface;

class DatabaseUserThemePreferenceRepository implements UserThemePreferenceRepositoryInterface
{
    private EntityStoreInterface $entityStore;

    public function __construct(EntityStoreInterface|Connection|null $entityStoreOrConnection = null)
    {
        if ($entityStoreOrConnection instanceof EntityStoreInterface) {
            $this->entityStore = $entityStoreOrConnection;
        } elseif ($entityStoreOrConnection instanceof Connection) {
            $this->entityStore = new EntityManager($entityStoreOrConnection);
        } elseif (function_exists('app') && app()->has(EntityStoreInterface::class)) {
            $this->entityStore = app(EntityStoreInterface::class);
        } else {
            $this->entityStore = new EntityManager();
        }
    }

    public function getPreferences(int $userId, string $tenantId = 'default', string $themeName = 'default'): array
    {
        if ($userId <= 0) {
            return [];
        }

        $record = $this->entityStore->findOneBy(UserThemePreference::class, [
            'user_id' => $userId,
            'tenant_id' => $tenantId,
            'theme_name' => $themeName,
        ]);

        if ($record === null || empty($record->preferences)) {
            return [];
        }

        $decoded = json_decode((string)$record->preferences, true);
        return is_array($decoded) ? $decoded : [];
    }

    public function savePreferences(int $userId, array $preferences, string $tenantId = 'default', string $themeName = 'default'): bool
    {
        if ($userId <= 0) {
            return false;
        }

        $existing = $this->entityStore->findOneBy(UserThemePreference::class, [
            'user_id' => $userId,
            'tenant_id' => $tenantId,
            'theme_name' => $themeName,
        ]);

        if (!$existing instanceof UserThemePreference) {
            $existing = new UserThemePreference();
            $existing->user_id = $userId;
            $existing->tenant_id = $tenantId;
            $existing->theme_name = $themeName;
        }

        $current = !empty($existing->preferences) ? json_decode((string)$existing->preferences, true) : [];
        if (!is_array($current)) {
            $current = [];
        }

        $merged = array_merge($current, $preferences);
        $existing->preferences = (string)json_encode($merged);
        $existing->updated_at = date('Y-m-d H:i:s');
        $this->entityStore->save($existing);

        return true;
    }

    public function resetPreferences(int $userId, string $tenantId = 'default', string $themeName = 'default'): bool
    {
        if ($userId <= 0) {
            return false;
        }

        $this->entityStore->deleteWhere(UserThemePreference::class, [
            'user_id' => $userId,
            'tenant_id' => $tenantId,
            'theme_name' => $themeName,
        ]);

        return true;
    }
}
