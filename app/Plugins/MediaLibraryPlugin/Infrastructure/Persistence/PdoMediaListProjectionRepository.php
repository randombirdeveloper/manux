<?php

declare(strict_types=1);

namespace App\Plugins\MediaLibraryPlugin\Infrastructure\Persistence;

use App\Database\Connection;
use App\Database\MemoryPdo;
use App\Plugins\MediaLibraryPlugin\Domain\Repositories\MediaListProjectionRepositoryInterface;
use PDO;

class PdoMediaListProjectionRepository implements MediaListProjectionRepositoryInterface
{
    private PDO|MemoryPdo $pdo;

    public function __construct(?Connection $connection = null, PDO|MemoryPdo|null $pdo = null)
    {
        if ($pdo !== null) {
            $this->pdo = $pdo;
        } elseif ($connection !== null) {
            $this->pdo = $connection->getPdo();
        } else {
            $this->pdo = (new Connection())->getPdo();
        }
    }

    public function getCustomListRow(int $listId, string $tenantId = 'default'): ?array
    {
        $stmt = $this->pdo->prepare("SELECT * FROM media_custom_lists WHERE id = :id AND tenant_id = :tenant_id");
        $stmt->execute(['id' => $listId, 'tenant_id' => $tenantId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return is_array($row) ? $row : null;
    }

    public function getCustomListItems(int $listId): array
    {
        $stmt = $this->pdo->prepare("
            SELECT mcli.id as item_id, mcli.media_item_id, mcli.position, mi.type, mi.cover_image
            FROM media_custom_list_items mcli
            LEFT JOIN media_items mi ON mi.id = mcli.media_item_id
            WHERE mcli.list_id = :list_id
            ORDER BY mcli.position ASC
        ");
        $stmt->execute(['list_id' => $listId]);

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function updateCustomListCoverAndCount(int $listId, ?int $coverEntryId, int $entriesCount): void
    {
        $stmt = $this->pdo->prepare("UPDATE media_custom_lists SET cover_entry_id = :cover_entry_id, entries_count = :entries_count WHERE id = :id");
        $stmt->execute([
            'cover_entry_id' => $coverEntryId,
            'entries_count' => $entriesCount,
            'id' => $listId,
        ]);
    }

    public function getTierListRow(int $tierListId, string $tenantId = 'default'): ?array
    {
        $stmt = $this->pdo->prepare("SELECT * FROM media_tier_lists WHERE id = :id AND tenant_id = :tenant_id");
        $stmt->execute(['id' => $tierListId, 'tenant_id' => $tenantId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return is_array($row) ? $row : null;
    }

    public function getMediaItemsByIds(array $ids): array
    {
        if ($ids === []) {
            return [];
        }

        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $this->pdo->prepare("SELECT id, type, cover_image FROM media_items WHERE id IN ({$placeholders})");
        $stmt->execute(array_values($ids));

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function updateTierListCover(int $tierListId, ?int $coverEntryId): void
    {
        $stmt = $this->pdo->prepare("UPDATE media_tier_lists SET cover_entry_id = :cover_entry_id WHERE id = :id");
        $stmt->execute([
            'cover_entry_id' => $coverEntryId,
            'id' => $tierListId,
        ]);
    }

    public function getLikeCount(string $kind, int $id, string $tenantId = 'default'): int
    {
        $stmt = $this->pdo->prepare("SELECT COUNT(*) FROM media_list_likes WHERE tenant_id = :tenant_id AND list_kind = :kind AND list_id = :id");
        $stmt->execute([
            'tenant_id' => $tenantId,
            'kind' => $kind,
            'id' => $id,
        ]);

        return (int)$stmt->fetchColumn();
    }

    public function upsertDiscoveryRecord(array $params): void
    {
        if ($this->isSqlite()) {
            $sql = "
                INSERT INTO media_list_discovery_index (
                    tenant_id, list_kind, list_id, owner_user_id, title, slug, description, visibility,
                    cover_image_path, cover_entry_id, entries_count, anime_count, manga_count, like_count,
                    created_at, updated_at
                ) VALUES (
                    :tenant_id, :list_kind, :list_id, :owner_user_id, :title, :slug, :description, :visibility,
                    :cover_image_path, :cover_entry_id, :entries_count, :anime_count, :manga_count, :like_count,
                    :created_at, :updated_at
                )
                ON CONFLICT(tenant_id, list_kind, list_id) DO UPDATE SET
                    title = excluded.title,
                    slug = excluded.slug,
                    description = excluded.description,
                    visibility = excluded.visibility,
                    cover_image_path = excluded.cover_image_path,
                    cover_entry_id = excluded.cover_entry_id,
                    entries_count = excluded.entries_count,
                    anime_count = excluded.anime_count,
                    manga_count = excluded.manga_count,
                    like_count = excluded.like_count,
                    updated_at = excluded.updated_at
            ";
        } else {
            $sql = "
                INSERT INTO media_list_discovery_index (
                    tenant_id, list_kind, list_id, owner_user_id, title, slug, description, visibility,
                    cover_image_path, cover_entry_id, entries_count, anime_count, manga_count, like_count,
                    created_at, updated_at
                ) VALUES (
                    :tenant_id, :list_kind, :list_id, :owner_user_id, :title, :slug, :description, :visibility,
                    :cover_image_path, :cover_entry_id, :entries_count, :anime_count, :manga_count, :like_count,
                    :created_at, :updated_at
                )
                ON DUPLICATE KEY UPDATE
                    title = VALUES(title),
                    slug = VALUES(slug),
                    description = VALUES(description),
                    visibility = VALUES(visibility),
                    cover_image_path = VALUES(cover_image_path),
                    cover_entry_id = VALUES(cover_entry_id),
                    entries_count = VALUES(entries_count),
                    anime_count = VALUES(anime_count),
                    manga_count = VALUES(manga_count),
                    like_count = VALUES(like_count),
                    updated_at = VALUES(updated_at)
            ";
        }

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
    }

    public function deleteDiscoveryRecord(string $kind, int $listId, string $tenantId = 'default'): void
    {
        $stmt = $this->pdo->prepare("DELETE FROM media_list_discovery_index WHERE tenant_id = :tenant_id AND list_kind = :kind AND list_id = :list_id");
        $stmt->execute(['tenant_id' => $tenantId, 'kind' => $kind, 'list_id' => $listId]);
    }

    public function deleteLikesForList(string $kind, int $listId, string $tenantId = 'default'): void
    {
        $stmt = $this->pdo->prepare("DELETE FROM media_list_likes WHERE tenant_id = :tenant_id AND list_kind = :kind AND list_id = :list_id");
        $stmt->execute(['tenant_id' => $tenantId, 'kind' => $kind, 'list_id' => $listId]);
    }

    public function getAllCustomLists(?string $tenantId = null): array
    {
        $sql = "SELECT id, tenant_id FROM media_custom_lists";
        $params = [];
        if ($tenantId !== null) {
            $sql .= " WHERE tenant_id = :tenant_id";
            $params['tenant_id'] = $tenantId;
        }
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    public function getAllTierLists(?string $tenantId = null): array
    {
        $sql = "SELECT id, tenant_id FROM media_tier_lists";
        $params = [];
        if ($tenantId !== null) {
            $sql .= " WHERE tenant_id = :tenant_id";
            $params['tenant_id'] = $tenantId;
        }
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return $stmt->fetchAll(PDO::FETCH_ASSOC) ?: [];
    }

    private function isSqlite(): bool
    {
        if ($this->pdo instanceof MemoryPdo) {
            return true;
        }

        if (method_exists($this->pdo, 'getAttribute')) {
            return (string)$this->pdo->getAttribute(PDO::ATTR_DRIVER_NAME) === 'sqlite';
        }

        return true;
    }
}
