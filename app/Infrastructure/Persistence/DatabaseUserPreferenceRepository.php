<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Domain\Entities\UserPreference;
use App\Domain\Repositories\UserPreferenceRepositoryInterface;

final class DatabaseUserPreferenceRepository implements UserPreferenceRepositoryInterface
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

    public function findByUser(int $userId, string $tenantId = 'default'): UserPreference
    {
        $pref = $this->entityStore->findOneBy(UserPreference::class, [
            'tenant_id' => $tenantId,
            'user_id' => $userId,
        ]);

        if ($pref instanceof UserPreference) {
            return $pref;
        }

        $default = new UserPreference();
        $default->tenant_id = $tenantId;
        $default->user_id = $userId;
        $default->default_feed_tab = 'community';
        $default->search_view_mode = 'compact';
        $default->revision = 1;

        return $default;
    }

    public function save(UserPreference $preference): void
    {
        $preference->updated_at = date('Y-m-d H:i:s');

        $existing = $this->entityStore->findOneBy(UserPreference::class, [
            'tenant_id' => $preference->tenant_id,
            'user_id' => $preference->user_id,
        ]);

        if ($existing instanceof UserPreference && $preference->id === null) {
            $preference->id = $existing->id;
        }

        $this->entityStore->save($preference);
    }
}
