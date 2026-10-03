<?php

declare(strict_types=1);

namespace App\Plugins\PwaPlugin\Infrastructure\Persistence;

use App\Database\Connection;
use App\Database\Query\Expression;
use App\Database\Query\QueryBuilder;
use PDO;

final class PwaOfflineSyncRepository
{
    private Connection $connection;

    public function __construct(Connection|PDO|null $connection = null)
    {
        if ($connection instanceof Connection) {
            $this->connection = $connection;
        } elseif ($connection instanceof PDO) {
            $this->connection = new Connection($connection);
        } else {
            $this->connection = Connection::getSharedInstance() ?? new Connection();
        }
    }

    public function findExistingAction(string $mutationId, string $tenantId): ?array
    {
        $res = (new QueryBuilder($this->connection))
            ->table('pwa_offline_actions')
            ->select('id', 'status')
            ->where('client_mutation_id', '=', $mutationId)
            ->where('tenant_id', '=', $tenantId)
            ->first();

        return is_array($res) ? $res : null;
    }

    public function markActionSynced(int $id): void
    {
        $now = date('Y-m-d H:i:s');
        (new QueryBuilder($this->connection))
            ->table('pwa_offline_actions')
            ->where('id', '=', $id)
            ->update([
                'status' => 'synced',
                'synced_at' => $now,
                'error_message' => null,
                'updated_at' => $now,
            ]);
    }

    public function insertSyncedAction(string $tenantId, int $userId, string $actionType, string $payloadString, string $mutationId): void
    {
        $now = date('Y-m-d H:i:s');
        (new QueryBuilder($this->connection))
            ->table('pwa_offline_actions')
            ->insert([
                'tenant_id' => $tenantId,
                'user_id' => $userId,
                'action_type' => $actionType,
                'payload' => $payloadString,
                'client_mutation_id' => $mutationId,
                'status' => 'synced',
                'retry_count' => 0,
                'created_at' => $now,
                'synced_at' => $now,
            ]);
    }

    public function markActionFailed(int $id, string $errorKey): void
    {
        $now = date('Y-m-d H:i:s');
        (new QueryBuilder($this->connection))
            ->table('pwa_offline_actions')
            ->where('id', '=', $id)
            ->update([
                'status' => 'failed',
                'retry_count' => new Expression('retry_count + 1'),
                'error_message' => $errorKey,
                'updated_at' => $now,
            ]);
    }

    public function insertFailedAction(string $tenantId, int $userId, string $actionType, string $payloadString, string $mutationId, string $errorKey): void
    {
        $now = date('Y-m-d H:i:s');
        (new QueryBuilder($this->connection))
            ->table('pwa_offline_actions')
            ->insert([
                'tenant_id' => $tenantId,
                'user_id' => $userId,
                'action_type' => $actionType,
                'payload' => $payloadString,
                'client_mutation_id' => $mutationId,
                'status' => 'failed',
                'retry_count' => 1,
                'error_message' => $errorKey,
                'created_at' => $now,
            ]);
    }

    public function getStorageCounts(int $userId, string $tenantId): array
    {
        $pendingCount = (new QueryBuilder($this->connection))
            ->table('pwa_offline_actions')
            ->where('user_id', '=', $userId)
            ->where('tenant_id', '=', $tenantId)
            ->where('status', '=', 'pending')
            ->count();

        $syncedCount = (new QueryBuilder($this->connection))
            ->table('pwa_offline_actions')
            ->where('user_id', '=', $userId)
            ->where('tenant_id', '=', $tenantId)
            ->where('status', '=', 'synced')
            ->count();

        return [
            'pending' => $pendingCount,
            'synced' => $syncedCount,
        ];
    }
}
