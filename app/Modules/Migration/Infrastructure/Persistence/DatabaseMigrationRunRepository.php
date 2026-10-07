<?php

declare(strict_types=1);

namespace App\Modules\Migration\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Modules\Migration\Domain\Contract\MigrationRunRepositoryInterface;
use App\Modules\Migration\Domain\Model\MigrationRun;

class DatabaseMigrationRunRepository implements MigrationRunRepositoryInterface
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

    public function findByUuid(string $uuid): ?MigrationRun
    {
        $result = $this->entityStore->findOneBy(MigrationRun::class, ['run_uuid' => $uuid]);
        return $result instanceof MigrationRun ? $result : null;
    }

    public function findLatestActiveByTenant(int $tenantId): ?MigrationRun
    {
        $runs = $this->entityStore->findBy(MigrationRun::class, ['tenant_id' => $tenantId], ['id' => 'DESC'], 10);
        foreach ($runs as $run) {
            if ($run instanceof MigrationRun && in_array($run->status, ['draft', 'analyzed', 'running', 'paused', 'validating', 'ready_for_cutover'], true)) {
                return $run;
            }
        }
        return null;
    }

    public function listAll(int $tenantId = 1, int $limit = 50, int $offset = 0): array
    {
        $runs = $this->entityStore->findBy(MigrationRun::class, ['tenant_id' => $tenantId], ['id' => 'DESC'], $limit, $offset);
        return is_array($runs) ? $runs : [];
    }

    public function save(MigrationRun $run): void
    {
        $run->updated_at = date('Y-m-d H:i:s');
        $this->entityStore->save($run);
    }

    public function delete(string $uuid): void
    {
        $this->entityStore->deleteWhere(MigrationRun::class, ['run_uuid' => $uuid]);
    }
}
