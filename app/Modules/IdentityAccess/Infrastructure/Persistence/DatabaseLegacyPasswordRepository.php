<?php

declare(strict_types=1);

namespace App\Modules\IdentityAccess\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Domain\Entities\LegacyUserPassword;
use App\Modules\IdentityAccess\Domain\Repository\LegacyPasswordRepositoryInterface;

class DatabaseLegacyPasswordRepository implements LegacyPasswordRepositoryInterface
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

    public function findByUserId(int $userId): ?LegacyUserPassword
    {
        $result = $this->entityStore->findOneBy(LegacyUserPassword::class, ['user_id' => $userId]);
        return $result instanceof LegacyUserPassword ? $result : null;
    }

    public function save(LegacyUserPassword $record): void
    {
        $this->entityStore->save($record);
    }

    public function deleteByUserId(int $userId): void
    {
        $this->entityStore->deleteWhere(LegacyUserPassword::class, ['user_id' => $userId]);
    }
}
