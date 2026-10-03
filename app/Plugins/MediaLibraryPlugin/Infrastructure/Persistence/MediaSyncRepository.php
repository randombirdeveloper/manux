<?php

declare(strict_types=1);

namespace App\Plugins\MediaLibraryPlugin\Infrastructure\Persistence;

use App\Database\Connection;
use App\Database\Query\QueryBuilder;

final class MediaSyncRepository
{
    private Connection $connection;

    public function __construct(?Connection $connection = null)
    {
        $this->connection = $connection ?? new Connection();
    }

    public function logSync(
        string $tenantId,
        int $userId,
        string $providerKey,
        string $direction,
        int $syncedCount,
        int $conflictCount,
        string $status,
        string $detailsJson
    ): void {
        $now = date('Y-m-d H:i:s');
        (new QueryBuilder($this->connection))
            ->table('media_sync_logs')
            ->insert([
                'tenant_id' => $tenantId,
                'user_id' => $userId,
                'provider' => $providerKey,
                'direction' => $direction,
                'items_synced' => $syncedCount,
                'items_conflicted' => $conflictCount,
                'status' => $status,
                'details' => $detailsJson,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
    }

    public function getSyncLogs(int $userId, string $tenantId = 'default'): array
    {
        $rows = (new QueryBuilder($this->connection))
            ->table('media_sync_logs')
            ->where('user_id', '=', $userId)
            ->where('tenant_id', '=', $tenantId)
            ->orderBy('created_at', 'desc')
            ->limit(20)
            ->get();

        return is_array($rows) ? $rows : [];
    }
}
