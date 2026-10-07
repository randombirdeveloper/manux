<?php

declare(strict_types=1);

namespace App\Modules\Migration\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Modules\Migration\Domain\Contract\MigrationFeatureMatchRepositoryInterface;
use App\Modules\Migration\Domain\Model\MigrationFeatureMatch;

class DatabaseMigrationFeatureMatchRepository implements MigrationFeatureMatchRepositoryInterface
{
    private EntityStoreInterface $entityStore;

    public function __construct(EntityStoreInterface|Connection|null $entityStoreOrConnection = null)
    {
        if ($entityStoreOrConnection instanceof EntityStoreInterface) {
            $this->entityStore = $entityStoreOrConnection;
        } elseif ($entityStoreOrConnection instanceof Connection) {
            $this->entityStore = new EntityManager($entityStoreOrConnection);
        } else {
            $this->entityStore = new EntityManager();
        }
    }

    public function save(MigrationFeatureMatch $match): void
    {
        $this->entityStore->save($match);
    }

    public function listByRun(string $runUuid): array
    {
        $matches = $this->entityStore->findBy(MigrationFeatureMatch::class, ['run_uuid' => $runUuid], ['confidence_score' => 'DESC']);
        return is_array($matches) ? $matches : [];
    }

    public function deleteByRun(string $runUuid): void
    {
        $this->entityStore->deleteWhere(MigrationFeatureMatch::class, ['run_uuid' => $runUuid]);
    }
}
