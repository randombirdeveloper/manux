<?php

declare(strict_types=1);

namespace App\Modules\Migration\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Modules\Migration\Domain\Contract\MigrationArtifactRepositoryInterface;
use App\Modules\Migration\Domain\Model\MigrationArtifact;

class DatabaseMigrationArtifactRepository implements MigrationArtifactRepositoryInterface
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

    public function save(MigrationArtifact $artifact): void
    {
        $this->entityStore->save($artifact);
    }

    public function findByRunAndType(string $runUuid, string $type): ?MigrationArtifact
    {
        $result = $this->entityStore->findOneBy(MigrationArtifact::class, [
            'run_uuid' => $runUuid,
            'artifact_type' => $type,
        ]);
        return $result instanceof MigrationArtifact ? $result : null;
    }

    public function listByRun(string $runUuid): array
    {
        $items = $this->entityStore->findBy(MigrationArtifact::class, ['run_uuid' => $runUuid], ['id' => 'DESC']);
        return is_array($items) ? $items : [];
    }

    public function deleteByRun(string $runUuid): void
    {
        $this->entityStore->deleteWhere(MigrationArtifact::class, ['run_uuid' => $runUuid]);
    }
}
