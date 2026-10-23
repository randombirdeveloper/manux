<?php

declare(strict_types=1);

namespace App\Plugins\MediaLibraryPlugin\Infrastructure\Persistence;

use App\Database\Connection;
use App\Database\MemoryPdo;
use App\Database\Query\QueryBuilder;
use App\Plugins\MediaLibraryPlugin\Domain\Repositories\MediaListProjectionRepositoryInterface;
use PDO;

class PdoMediaListProjectionRepository implements MediaListProjectionRepositoryInterface
{
    private Connection $connection;

    public function __construct(?Connection $connection = null, PDO|MemoryPdo|null $pdo = null)
    {
        if ($connection !== null) {
            $this->connection = $connection;
        } elseif ($pdo !== null) {
            $this->connection = new Connection($pdo);
        } else {
            $this->connection = function_exists('app') && app()->has(Connection::class) ? app(Connection::class) : new Connection();
        }
    }

    public function getCustomListRow(int $listId, string $tenantId = 'default'): ?array
    {
        $row = (new QueryBuilder($this->connection))
            ->table('media_custom_lists')
            ->where('id', '=', $listId)
            ->where('tenant_id', '=', $tenantId)
            ->first();

        return is_array($row) ? $row : null;
    }

    public function getCustomListItems(int $listId): array
    {
        return (new QueryBuilder($this->connection))
            ->table('media_custom_list_items', 'mcli')
            ->select('mcli.id as item_id', 'mcli.media_item_id', 'mcli.position', 'mi.type', 'mi.cover_image')
            ->leftJoin('media_items as mi', 'mi.id', '=', 'mcli.media_item_id')
            ->where('mcli.list_id', '=', $listId)
            ->orderBy('mcli.position', 'ASC')
            ->get();
    }

    public function updateCustomListCoverAndCount(int $listId, ?int $coverEntryId, int $entriesCount): void
    {
        (new QueryBuilder($this->connection))
            ->table('media_custom_lists')
            ->where('id', '=', $listId)
            ->update([
                'cover_entry_id' => $coverEntryId,
                'entries_count' => $entriesCount,
            ]);
    }

    public function getTierListRow(int $tierListId, string $tenantId = 'default'): ?array
    {
        $row = (new QueryBuilder($this->connection))
            ->table('media_tier_lists')
            ->where('id', '=', $tierListId)
            ->where('tenant_id', '=', $tenantId)
            ->first();

        return is_array($row) ? $row : null;
    }

    public function getMediaItemsByIds(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        return (new QueryBuilder($this->connection))
            ->table('media_items')
            ->select('id', 'type', 'cover_image')
            ->whereIn('id', array_values($ids))
            ->get();
    }

    public function updateTierListCover(int $tierListId, ?int $coverEntryId): void
    {
        (new QueryBuilder($this->connection))
            ->table('media_tier_lists')
            ->where('id', '=', $tierListId)
            ->update([
                'cover_entry_id' => $coverEntryId,
            ]);
    }

    public function getLikeCount(string $kind, int $id, string $tenantId = 'default'): int
    {
        return (new QueryBuilder($this->connection))
            ->table('media_list_likes')
            ->where('tenant_id', '=', $tenantId)
            ->where('list_kind', '=', $kind)
            ->where('list_id', '=', $id)
            ->count();
    }

    public function upsertDiscoveryRecord(array $params): void
    {
        (new QueryBuilder($this->connection))
            ->table('media_list_discovery_index')
            ->upsert(
                $params,
                ['tenant_id', 'list_kind', 'list_id'],
                [
                    'title',
                    'slug',
                    'description',
                    'visibility',
                    'cover_image_path',
                    'cover_entry_id',
                    'entries_count',
                    'anime_count',
                    'manga_count',
                    'like_count',
                    'updated_at',
                ]
            );
    }

    public function deleteDiscoveryRecord(string $kind, int $listId, string $tenantId = 'default'): void
    {
        (new QueryBuilder($this->connection))
            ->table('media_list_discovery_index')
            ->where('tenant_id', '=', $tenantId)
            ->where('list_kind', '=', $kind)
            ->where('list_id', '=', $listId)
            ->delete();
    }

    public function deleteLikesForList(string $kind, int $listId, string $tenantId = 'default'): void
    {
        (new QueryBuilder($this->connection))
            ->table('media_list_likes')
            ->where('tenant_id', '=', $tenantId)
            ->where('list_kind', '=', $kind)
            ->where('list_id', '=', $listId)
            ->delete();
    }

    public function getAllCustomLists(?string $tenantId = null): array
    {
        $qb = (new QueryBuilder($this->connection))
            ->table('media_custom_lists')
            ->select('id', 'tenant_id');
        if ($tenantId !== null) {
            $qb->where('tenant_id', '=', $tenantId);
        }

        return $qb->get();
    }

    public function getAllTierLists(?string $tenantId = null): array
    {
        $qb = (new QueryBuilder($this->connection))
            ->table('media_tier_lists')
            ->select('id', 'tenant_id');
        if ($tenantId !== null) {
            $qb->where('tenant_id', '=', $tenantId);
        }

        return $qb->get();
    }
}

