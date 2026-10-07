<?php

declare(strict_types=1);

namespace App\Modules\Migration\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Modules\Migration\Domain\Contract\MigrationIdMapRepositoryInterface;
use App\Modules\Migration\Domain\Model\MigrationIdMap;
use PDO;

class DatabaseMigrationIdMapRepository implements MigrationIdMapRepositoryInterface
{
    private EntityStoreInterface $entityStore;
    private ?Connection $connection;

    public function __construct(EntityStoreInterface|Connection|null $entityStoreOrConnection = null)
    {
        if ($entityStoreOrConnection instanceof EntityStoreInterface) {
            $this->entityStore = $entityStoreOrConnection;
            $this->connection = null;
        } elseif ($entityStoreOrConnection instanceof Connection) {
            $this->connection = $entityStoreOrConnection;
            $this->entityStore = new EntityManager($entityStoreOrConnection);
        } else {
            $this->connection = new Connection();
            $this->entityStore = new EntityManager($this->connection);
        }
    }

    public function findTargetId(string $runUuid, string $entityType, string $sourceId): ?string
    {
        $result = $this->entityStore->findOneBy(MigrationIdMap::class, [
            'run_uuid' => $runUuid,
            'entity_type' => $entityType,
            'source_id' => (string)$sourceId,
        ]);
        return $result instanceof MigrationIdMap ? (string)$result->target_id : null;
    }

    public function findSourceId(string $runUuid, string $entityType, string $targetId): ?string
    {
        $result = $this->entityStore->findOneBy(MigrationIdMap::class, [
            'run_uuid' => $runUuid,
            'entity_type' => $entityType,
            'target_id' => (string)$targetId,
        ]);
        return $result instanceof MigrationIdMap ? (string)$result->source_id : null;
    }

    public function recordMapping(string $runUuid, int $tenantId, string $entityType, string $sourceId, string $targetId, array $metadata = []): void
    {
        $existing = $this->findTargetId($runUuid, $entityType, $sourceId);
        if ($existing !== null) {
            return;
        }

        $map = new MigrationIdMap();
        $map->run_uuid = $runUuid;
        $map->tenant_id = $tenantId;
        $map->entity_type = $entityType;
        $map->source_id = (string)$sourceId;
        $map->target_id = (string)$targetId;
        if (!empty($metadata)) {
            $map->setParsedMetadata($metadata);
        }
        $this->entityStore->save($map);
    }

    public function recordBatch(string $runUuid, int $tenantId, string $entityType, array $mappings): void
    {
        if (empty($mappings)) {
            return;
        }

        $pdo = $this->connection?->getPdo();
        if ($pdo instanceof PDO) {
            $now = date('Y-m-d H:i:s');
            $stmt = $pdo->prepare("INSERT INTO migration_id_map (run_uuid, tenant_id, entity_type, source_id, target_id, metadata, created_at) VALUES (?, ?, ?, ?, ?, ?, ?)");
            foreach ($mappings as $item) {
                $sourceId = (string)($item['source_id'] ?? '');
                $targetId = (string)($item['target_id'] ?? '');
                $meta = !empty($item['metadata']) ? json_encode($item['metadata'], JSON_UNESCAPED_UNICODE) : null;
                if ($sourceId !== '' && $targetId !== '') {
                    try {
                        $stmt->execute([$runUuid, $tenantId, $entityType, $sourceId, $targetId, $meta, $now]);
                    } catch (\Throwable $e) {
                        error_log('[migration] ' . $e->getMessage());
                    }
                }
            }
            return;
        }

        foreach ($mappings as $item) {
            $this->recordMapping(
                $runUuid,
                $tenantId,
                $entityType,
                (string)($item['source_id'] ?? ''),
                (string)($item['target_id'] ?? ''),
                (array)($item['metadata'] ?? [])
            );
        }
    }

    public function listMappings(string $runUuid, string $entityType, int $limit = 100, int $offset = 0): array
    {
        $items = $this->entityStore->findBy(MigrationIdMap::class, [
            'run_uuid' => $runUuid,
            'entity_type' => $entityType,
        ], ['id' => 'ASC'], $limit, $offset);
        return is_array($items) ? $items : [];
    }

    public function countByEntityType(string $runUuid, string $entityType): int
    {
        $pdo = $this->connection?->getPdo();
        if ($pdo instanceof PDO) {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM migration_id_map WHERE run_uuid = ? AND entity_type = ?");
            $stmt->execute([$runUuid, $entityType]);
            return (int)$stmt->fetchColumn();
        }
        return count($this->listMappings($runUuid, $entityType, 100000));
    }

    public function deleteByRun(string $runUuid): void
    {
        $this->entityStore->deleteWhere(MigrationIdMap::class, ['run_uuid' => $runUuid]);
    }
}
