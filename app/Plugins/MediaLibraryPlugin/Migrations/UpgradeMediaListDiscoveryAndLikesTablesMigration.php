<?php

declare(strict_types=1);

namespace App\Plugins\MediaLibraryPlugin\Migrations;

use App\Database\MemoryPdo;
use App\Database\Migration;
use App\Database\MigrationDatabase;
use App\Database\Query\QueryBuilder;
use PDO;

class UpgradeMediaListDiscoveryAndLikesTablesMigration extends Migration
{
    public function up(object $pdo): void
    {
        assert($pdo instanceof PDO || $pdo instanceof MemoryPdo || $pdo instanceof MigrationDatabase);
        $conn = $pdo instanceof MigrationDatabase ? $pdo->getPdo() : $pdo;
        $driver = $this->driver($pdo);

        if ($this->hasTable($pdo, 'media_custom_lists')) {
            $this->addColumn($pdo, 'media_custom_lists', 'cover_image_path', 'VARCHAR(500) NULL');
            $this->addColumn($pdo, 'media_custom_lists', 'cover_entry_id', 'INTEGER NULL');
        }

        if ($driver === 'sqlite') {
            $pdo->exec("CREATE TABLE IF NOT EXISTS media_list_discovery_index (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                tenant_id VARCHAR(64) NOT NULL DEFAULT 'default',
                list_kind VARCHAR(32) NOT NULL,
                list_id INTEGER NOT NULL,
                owner_user_id INTEGER NOT NULL,
                title VARCHAR(255) NOT NULL,
                slug VARCHAR(255) NOT NULL,
                description TEXT NULL,
                visibility VARCHAR(32) NOT NULL DEFAULT 'public',
                cover_image_path VARCHAR(500) NULL,
                cover_entry_id INTEGER NULL,
                entries_count INTEGER NOT NULL DEFAULT 0,
                anime_count INTEGER NOT NULL DEFAULT 0,
                manga_count INTEGER NOT NULL DEFAULT 0,
                like_count INTEGER NOT NULL DEFAULT 0,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                UNIQUE(tenant_id, list_kind, list_id)
            )");
            $pdo->exec("CREATE INDEX IF NOT EXISTS idx_mldi_discovery ON media_list_discovery_index (tenant_id, visibility, list_kind, updated_at)");
            $pdo->exec("CREATE INDEX IF NOT EXISTS idx_mldi_owner ON media_list_discovery_index (tenant_id, owner_user_id, updated_at)");
            $pdo->exec("CREATE INDEX IF NOT EXISTS idx_mldi_likes ON media_list_discovery_index (tenant_id, visibility, like_count)");
            $pdo->exec("CREATE INDEX IF NOT EXISTS idx_mldi_entries ON media_list_discovery_index (tenant_id, visibility, entries_count)");
            $pdo->exec("CREATE INDEX IF NOT EXISTS idx_mldi_created ON media_list_discovery_index (tenant_id, visibility, created_at)");

            $pdo->exec("CREATE TABLE IF NOT EXISTS media_list_likes (
                id INTEGER PRIMARY KEY AUTOINCREMENT,
                tenant_id VARCHAR(64) NOT NULL DEFAULT 'default',
                list_kind VARCHAR(32) NOT NULL,
                list_id INTEGER NOT NULL,
                user_id INTEGER NOT NULL,
                created_at DATETIME NOT NULL,
                UNIQUE(tenant_id, list_kind, list_id, user_id)
            )");
            $pdo->exec("CREATE INDEX IF NOT EXISTS idx_mll_list ON media_list_likes (tenant_id, list_kind, list_id)");
            $pdo->exec("CREATE INDEX IF NOT EXISTS idx_mll_user ON media_list_likes (tenant_id, user_id, created_at)");
        } else {
            $pdo->exec("CREATE TABLE IF NOT EXISTS media_list_discovery_index (
                id INT AUTO_INCREMENT PRIMARY KEY,
                tenant_id VARCHAR(64) NOT NULL DEFAULT 'default',
                list_kind VARCHAR(32) NOT NULL,
                list_id INT NOT NULL,
                owner_user_id INT NOT NULL,
                title VARCHAR(255) NOT NULL,
                slug VARCHAR(255) NOT NULL,
                description TEXT NULL,
                visibility VARCHAR(32) NOT NULL DEFAULT 'public',
                cover_image_path VARCHAR(500) NULL,
                cover_entry_id INT NULL,
                entries_count INT NOT NULL DEFAULT 0,
                anime_count INT NOT NULL DEFAULT 0,
                manga_count INT NOT NULL DEFAULT 0,
                like_count INT NOT NULL DEFAULT 0,
                created_at DATETIME NOT NULL,
                updated_at DATETIME NOT NULL,
                UNIQUE KEY uq_mldi_item (tenant_id, list_kind, list_id),
                INDEX idx_mldi_discovery (tenant_id, visibility, list_kind, updated_at),
                INDEX idx_mldi_owner (tenant_id, owner_user_id, updated_at),
                INDEX idx_mldi_likes (tenant_id, visibility, like_count),
                INDEX idx_mldi_entries (tenant_id, visibility, entries_count),
                INDEX idx_mldi_created (tenant_id, visibility, created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

            $pdo->exec("CREATE TABLE IF NOT EXISTS media_list_likes (
                id INT AUTO_INCREMENT PRIMARY KEY,
                tenant_id VARCHAR(64) NOT NULL DEFAULT 'default',
                list_kind VARCHAR(32) NOT NULL,
                list_id INT NOT NULL,
                user_id INT NOT NULL,
                created_at DATETIME NOT NULL,
                UNIQUE KEY uq_mll_item_user (tenant_id, list_kind, list_id, user_id),
                INDEX idx_mll_list (tenant_id, list_kind, list_id),
                INDEX idx_mll_user (tenant_id, user_id, created_at)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        }

        $this->seedPermissions($conn);
        $this->backfillCustomLists($conn);
        $this->backfillTierLists($conn);
    }

    private function seedPermissions(PDO|MemoryPdo $conn): void
    {
        if (!$this->hasTable($conn, 'roles') || !$this->hasTable($conn, 'permissions') || !$this->hasTable($conn, 'role_permissions')) {
            return;
        }

        $now = date('Y-m-d H:i:s');
        $slug = 'media_lists.like';
        $name = 'permissions.media_lists.like';

        $existing = (new QueryBuilder($conn))
            ->table('permissions')
            ->where('slug', $slug)
            ->value('id');

        if ($existing === null) {
            $permId = (int)(new QueryBuilder($conn))
                ->table('permissions')
                ->insertGetId([
                    'name' => $name,
                    'slug' => $slug,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
        } else {
            $permId = (int)$existing;
        }

        $targetRoles = (new QueryBuilder($conn))
            ->table('roles')
            ->where(function (QueryBuilder $q): void {
                $q->whereIn('code', ['admin', 'administrator', 'super_admin', 'moderator', 'member', 'vip'])
                  ->orWhereIn('slug', ['admin', 'administrator', 'super_admin', 'moderator', 'member', 'vip', 'vip_member']);
            })
            ->pluck('id');

        foreach ($targetRoles as $rId) {
            $roleId = (int)$rId;
            $exists = (new QueryBuilder($conn))
                ->table('role_permissions')
                ->where('role_id', $roleId)
                ->where('permission_id', $permId)
                ->exists();

            if (!$exists) {
                (new QueryBuilder($conn))
                    ->table('role_permissions')
                    ->insert([
                        'role_id' => $roleId,
                        'permission_id' => $permId,
                    ]);
            }
        }
    }

    private function backfillCustomLists(PDO|MemoryPdo $conn): void
    {
        if (!$this->hasTable($conn, 'media_custom_lists') || !$this->hasTable($conn, 'media_list_discovery_index')) {
            return;
        }

        $stmt = $conn->query("SELECT * FROM media_custom_lists");
        $lists = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];

        foreach ($lists as $list) {
            $listId = (int)$list['id'];
            $tenantId = (string)($list['tenant_id'] ?? 'default');

            $itemsStmt = $conn->prepare("
                SELECT mcli.media_item_id, mcli.position, mi.type, mi.cover_image
                FROM media_custom_list_items mcli
                LEFT JOIN media_items mi ON mi.id = mcli.media_item_id
                WHERE mcli.list_id = :list_id
                ORDER BY mcli.position ASC
            ");
            $itemsStmt->execute(['list_id' => $listId]);
            $items = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);

            $entriesCount = count($items);
            $animeCount = 0;
            $mangaCount = 0;
            $resolvedCover = !empty($list['cover_image_path']) ? (string)$list['cover_image_path'] : null;

            foreach ($items as $item) {
                $type = (string)($item['type'] ?? '');
                if ($type === 'anime') {
                    $animeCount++;
                } elseif ($type === 'manga') {
                    $mangaCount++;
                }

                if ($resolvedCover === null && !empty($item['cover_image'])) {
                    $resolvedCover = (string)$item['cover_image'];
                }
            }

            $likeStmt = $conn->prepare("SELECT COUNT(*) FROM media_list_likes WHERE tenant_id = :tenant_id AND list_kind = 'collection' AND list_id = :list_id");
            $likeStmt->execute(['tenant_id' => $tenantId, 'list_id' => $listId]);
            $likeCount = (int)$likeStmt->fetchColumn();

            $upsertStmt = $conn->prepare("
                INSERT INTO media_list_discovery_index (
                    tenant_id, list_kind, list_id, owner_user_id, title, slug, description, visibility,
                    cover_image_path, cover_entry_id, entries_count, anime_count, manga_count, like_count,
                    created_at, updated_at
                ) VALUES (
                    :tenant_id, 'collection', :list_id, :owner_user_id, :title, :slug, :description, :visibility,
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
            ");

            if ($this->driver($conn) === 'sqlite') {
                $upsertStmt = $conn->prepare("
                    INSERT INTO media_list_discovery_index (
                        tenant_id, list_kind, list_id, owner_user_id, title, slug, description, visibility,
                        cover_image_path, cover_entry_id, entries_count, anime_count, manga_count, like_count,
                        created_at, updated_at
                    ) VALUES (
                        :tenant_id, 'collection', :list_id, :owner_user_id, :title, :slug, :description, :visibility,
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
                ");
            }

            $upsertStmt->execute([
                'tenant_id' => $tenantId,
                'list_id' => $listId,
                'owner_user_id' => (int)$list['user_id'],
                'title' => (string)$list['title'],
                'slug' => (string)$list['slug'],
                'description' => $list['description'] !== null ? (string)$list['description'] : null,
                'visibility' => (string)($list['visibility'] ?? 'public'),
                'cover_image_path' => $resolvedCover,
                'cover_entry_id' => !empty($list['cover_entry_id']) ? (int)$list['cover_entry_id'] : null,
                'entries_count' => $entriesCount,
                'anime_count' => $animeCount,
                'manga_count' => $mangaCount,
                'like_count' => $likeCount,
                'created_at' => (string)$list['created_at'],
                'updated_at' => (string)$list['updated_at'],
            ]);
        }
    }

    private function backfillTierLists(PDO|MemoryPdo $conn): void
    {
        if (!$this->hasTable($conn, 'media_tier_lists') || !$this->hasTable($conn, 'media_list_discovery_index')) {
            return;
        }

        $stmt = $conn->query("SELECT * FROM media_tier_lists");
        $tierLists = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];

        foreach ($tierLists as $tierList) {
            $listId = (int)$tierList['id'];
            $tenantId = (string)($tierList['tenant_id'] ?? 'default');
            $tiersJson = (string)($tierList['tiers_json'] ?? '');
            $data = json_decode($tiersJson, true);

            $mediaIds = [];
            if (is_array($data)) {
                $rows = $data['rows'] ?? $data['tiers'] ?? [];
                if (is_array($rows)) {
                    foreach ($rows as $row) {
                        $itemIds = $row['item_ids'] ?? $row['items'] ?? [];
                        if (is_array($itemIds)) {
                            foreach ($itemIds as $item) {
                                if (is_numeric($item)) {
                                    $mediaIds[] = (int)$item;
                                } elseif (is_array($item) && isset($item['id']) && is_numeric($item['id'])) {
                                    $mediaIds[] = (int)$item['id'];
                                }
                            }
                        }
                    }
                }
                $pool = $data['pool'] ?? $data['entry_pool'] ?? [];
                if (is_array($pool)) {
                    foreach ($pool as $item) {
                        if (is_numeric($item)) {
                            $mediaIds[] = (int)$item;
                        } elseif (is_array($item) && isset($item['id']) && is_numeric($item['id'])) {
                            $mediaIds[] = (int)$item['id'];
                        }
                    }
                }
            }

            $uniqueMediaIds = array_values(array_unique($mediaIds));
            $entriesCount = count($uniqueMediaIds);
            $animeCount = 0;
            $mangaCount = 0;
            $firstCover = null;

            if ($uniqueMediaIds !== []) {
                $placeholders = implode(',', array_fill(0, count($uniqueMediaIds), '?'));
                $itemStmt = $conn->prepare("SELECT id, type, cover_image FROM media_items WHERE id IN ({$placeholders})");
                $itemStmt->execute($uniqueMediaIds);
                $mediaItems = $itemStmt->fetchAll(PDO::FETCH_ASSOC);

                foreach ($mediaItems as $mItem) {
                    $mType = (string)($mItem['type'] ?? '');
                    if ($mType === 'anime') {
                        $animeCount++;
                    } elseif ($mType === 'manga') {
                        $mangaCount++;
                    }

                    if ($firstCover === null && !empty($mItem['cover_image'])) {
                        $firstCover = (string)$mItem['cover_image'];
                    }
                }
            }

            $resolvedCover = !empty($tierList['cover_image_path'])
                ? (string)$tierList['cover_image_path']
                : $firstCover;

            $likeStmt = $conn->prepare("SELECT COUNT(*) FROM media_list_likes WHERE tenant_id = :tenant_id AND list_kind = 'tier' AND list_id = :list_id");
            $likeStmt->execute(['tenant_id' => $tenantId, 'list_id' => $listId]);
            $likeCount = (int)$likeStmt->fetchColumn();

            $upsertStmt = $conn->prepare("
                INSERT INTO media_list_discovery_index (
                    tenant_id, list_kind, list_id, owner_user_id, title, slug, description, visibility,
                    cover_image_path, cover_entry_id, entries_count, anime_count, manga_count, like_count,
                    created_at, updated_at
                ) VALUES (
                    :tenant_id, 'tier', :list_id, :owner_user_id, :title, :slug, :description, :visibility,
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
            ");

            if ($this->driver($conn) === 'sqlite') {
                $upsertStmt = $conn->prepare("
                    INSERT INTO media_list_discovery_index (
                        tenant_id, list_kind, list_id, owner_user_id, title, slug, description, visibility,
                        cover_image_path, cover_entry_id, entries_count, anime_count, manga_count, like_count,
                        created_at, updated_at
                    ) VALUES (
                        :tenant_id, 'tier', :list_id, :owner_user_id, :title, :slug, :description, :visibility,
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
                ");
            }

            $upsertStmt->execute([
                'tenant_id' => $tenantId,
                'list_id' => $listId,
                'owner_user_id' => (int)$tierList['user_id'],
                'title' => (string)$tierList['title'],
                'slug' => (string)$tierList['slug'],
                'description' => $tierList['description'] !== null ? (string)$tierList['description'] : null,
                'visibility' => (string)($tierList['visibility'] ?? 'public'),
                'cover_image_path' => $resolvedCover,
                'cover_entry_id' => !empty($tierList['cover_entry_id']) ? (int)$tierList['cover_entry_id'] : null,
                'entries_count' => $entriesCount,
                'anime_count' => $animeCount,
                'manga_count' => $mangaCount,
                'like_count' => $likeCount,
                'created_at' => (string)$tierList['created_at'],
                'updated_at' => (string)$tierList['updated_at'],
            ]);
        }
    }

    public function down(object $pdo): void
    {
        assert($pdo instanceof PDO || $pdo instanceof MemoryPdo || $pdo instanceof MigrationDatabase);
        $conn = $pdo instanceof MigrationDatabase ? $pdo->getPdo() : $pdo;

        $pdo->exec("DROP TABLE IF EXISTS media_list_likes");
        $pdo->exec("DROP TABLE IF EXISTS media_list_discovery_index");

        if ($this->hasTable($conn, 'permissions') && $this->hasTable($conn, 'role_permissions')) {
            $permId = (new QueryBuilder($conn))
                ->table('permissions')
                ->where('slug', 'media_lists.like')
                ->value('id');

            if ($permId !== null) {
                (new QueryBuilder($conn))
                    ->table('role_permissions')
                    ->where('permission_id', (int)$permId)
                    ->delete();

                (new QueryBuilder($conn))
                    ->table('permissions')
                    ->where('id', (int)$permId)
                    ->delete();
            }
        }

        if ($this->hasTable($pdo, 'media_custom_lists')) {
            $this->dropColumn($pdo, 'media_custom_lists', 'cover_image_path');
            $this->dropColumn($pdo, 'media_custom_lists', 'cover_entry_id');
        }
    }
}
