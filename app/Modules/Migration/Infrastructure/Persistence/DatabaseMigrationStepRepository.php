<?php

declare(strict_types=1);

namespace App\Modules\Migration\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Modules\Migration\Domain\Contract\MigrationStepRepositoryInterface;
use App\Modules\Migration\Domain\Model\MigrationStep;

class DatabaseMigrationStepRepository implements MigrationStepRepositoryInterface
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

    public function findByRunAndKey(string $runUuid, string $stepKey): ?MigrationStep
    {
        $result = $this->entityStore->findOneBy(MigrationStep::class, [
            'run_uuid' => $runUuid,
            'step_key' => $stepKey,
        ]);
        return $result instanceof MigrationStep ? $result : null;
    }

    public function listByRun(string $runUuid): array
    {
        $steps = $this->entityStore->findBy(MigrationStep::class, ['run_uuid' => $runUuid], ['id' => 'ASC']);
        return is_array($steps) ? $steps : [];
    }

    public function save(MigrationStep $step): void
    {
        $this->entityStore->save($step);
    }

    public function deleteByRun(string $runUuid): void
    {
        $this->entityStore->deleteWhere(MigrationStep::class, ['run_uuid' => $runUuid]);
    }
}
