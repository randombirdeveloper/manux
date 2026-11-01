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
        $dialect = $this->dialect($pdo);
        $idDef = $dialect->autoIncrementPrimaryKeySql();
        $opts = $dialect->tableOptionsSql();

        if ($this->hasTable($pdo, 'media_custom_lists')) {
            $this->addColumn($pdo, 'media_custom_lists', 'cover_image_path', 'VARCHAR(500) NULL');
            $this->addColumn($pdo, 'media_custom_lists', 'cover_entry_id', 'INTEGER NULL');
        }

        $pdo->exec("CREATE TABLE IF NOT EXISTS media_list_discovery_index (
            id {$idDef},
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
        ){$opts}");
        $this->addIndex($pdo, 'media_list_discovery_index', 'idx_mldi_discovery', ['tenant_id', 'visibility', 'list_kind', 'updated_at']);
        $this->addIndex($pdo, 'media_list_discovery_index', 'idx_mldi_owner', ['tenant_id', 'owner_user_id', 'updated_at']);
        $this->addIndex($pdo, 'media_list_discovery_index', 'idx_mldi_likes', ['tenant_id', 'visibility', 'like_count']);
        $this->addIndex($pdo, 'media_list_discovery_index', 'idx_mldi_entries', ['tenant_id', 'visibility', 'entries_count']);
        $this->addIndex($pdo, 'media_list_discovery_index', 'idx_mldi_created', ['tenant_id', 'visibility', 'created_at']);

        $pdo->exec("CREATE TABLE IF NOT EXISTS media_list_likes (
            id {$idDef},
            tenant_id VARCHAR(64) NOT NULL DEFAULT 'default',
            list_kind VARCHAR(32) NOT NULL,
            list_id INTEGER NOT NULL,
            user_id INTEGER NOT NULL,
            created_at DATETIME NOT NULL,
            UNIQUE(tenant_id, list_kind, list_id, user_id)
        ){$opts}");
        $this->addIndex($pdo, 'media_list_likes', 'idx_mll_list', ['tenant_id', 'list_kind', 'list_id']);
        $this->addIndex($pdo, 'media_list_likes', 'idx_mll_user', ['tenant_id', 'user_id', 'created_at']);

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

        $existing = (new QueryBuilder($conn))->table('permissions')->where('slug', $slug)->value('id');
        $permId = $existing === null
            ? (int)(new QueryBuilder($conn))->table('permissions')->insertGetId([
                'name' => $name,
                'slug' => $slug,
                'created_at' => $now,
                'updated_at' => $now,
            ])
            : (int)$existing;

        $targetRoles = (new QueryBuilder($conn))
            ->table('roles')
            ->where(function (QueryBuilder $q): void {
                $q->whereIn('code', ['admin', 'administrator', 'super_admin', 'moderator', 'member', 'vip'])
                    ->orWhereIn('slug', ['admin', 'administrator', 'super_admin', 'moderator', 'member', 'vip', 'vip_member']);
            })
            ->pluck('id');

        foreach ($targetRoles as $rId) {
            $roleId = (int)$rId;
            $exists = (new QueryBuilder($conn))->table('role_permissions')->where('role_id', $roleId)->where('permission_id', $permId)->exists();
            if (!$exists) {
                (new QueryBuilder($conn))->table('role_permissions')->insert([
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

        $stmt = $conn->query('SELECT * FROM media_custom_lists');
        $lists = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];

        foreach ($lists as $list) {
            $listId = (int)$list['id'];
            $tenantId = (string)($list['tenant_id'] ?? 'default');
            $itemsStmt = $conn->prepare('SELECT mcli.media_item_id, mcli.position, mi.type, mi.cover_image FROM media_custom_list_items mcli LEFT JOIN media_items mi ON mi.id = mcli.media_item_id WHERE mcli.list_id = :list_id ORDER BY mcli.position ASC');
            $itemsStmt->execute(['list_id' => $listId]);
            $items = $itemsStmt->fetchAll(PDO::FETCH_ASSOC);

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

            $this->upsertDiscoveryRow($conn, [
                'tenant_id' => $tenantId,
                'list_kind' => 'collection',
                'list_id' => $listId,
                'owner_user_id' => (int)$list['user_id'],
                'title' => (string)$list['title'],
                'slug' => (string)$list['slug'],
                'description' => $list['description'] !== null ? (string)$list['description'] : null,
                'visibility' => (string)($list['visibility'] ?? 'public'),
                'cover_image_path' => $resolvedCover,
                'cover_entry_id' => !empty($list['cover_entry_id']) ? (int)$list['cover_entry_id'] : null,
                'entries_count' => count($items),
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

        $stmt = $conn->query('SELECT * FROM media_tier_lists');
        $tierLists = $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : [];

        foreach ($tierLists as $tierList) {
            $listId = (int)$tierList['id'];
            $tenantId = (string)($tierList['tenant_id'] ?? 'default');
            $data = json_decode((string)($tierList['tiers_json'] ?? ''), true);
            $mediaIds = $this->extractTierMediaIds(is_array($data) ? $data : []);
            $animeCount = 0;
            $mangaCount = 0;
            $firstCover = null;

            if ($mediaIds !== []) {
                $placeholders = implode(',', array_fill(0, count($mediaIds), '?'));
                $itemStmt = $conn->prepare("SELECT id, type, cover_image FROM media_items WHERE id IN ({$placeholders})");
                $itemStmt->execute($mediaIds);
                foreach ($itemStmt->fetchAll(PDO::FETCH_ASSOC) as $mItem) {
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

            $likeStmt = $conn->prepare("SELECT COUNT(*) FROM media_list_likes WHERE tenant_id = :tenant_id AND list_kind = 'tier' AND list_id = :list_id");
            $likeStmt->execute(['tenant_id' => $tenantId, 'list_id' => $listId]);

            $this->upsertDiscoveryRow($conn, [
                'tenant_id' => $tenantId,
                'list_kind' => 'tier',
                'list_id' => $listId,
                'owner_user_id' => (int)$tierList['user_id'],
                'title' => (string)$tierList['title'],
                'slug' => (string)$tierList['slug'],
                'description' => $tierList['description'] !== null ? (string)$tierList['description'] : null,
                'visibility' => (string)($tierList['visibility'] ?? 'public'),
                'cover_image_path' => !empty($tierList['cover_image_path']) ? (string)$tierList['cover_image_path'] : $firstCover,
                'cover_entry_id' => !empty($tierList['cover_entry_id']) ? (int)$tierList['cover_entry_id'] : null,
                'entries_count' => count($mediaIds),
                'anime_count' => $animeCount,
                'manga_count' => $mangaCount,
                'like_count' => (int)$likeStmt->fetchColumn(),
                'created_at' => (string)$tierList['created_at'],
                'updated_at' => (string)$tierList['updated_at'],
            ]);
        }
    }

    private function extractTierMediaIds(array $data): array
    {
        $mediaIds = [];
        $rows = $data['rows'] ?? $data['tiers'] ?? [];
        if (is_array($rows)) {
            foreach ($rows as $row) {
                foreach ((array)($row['item_ids'] ?? $row['items'] ?? []) as $item) {
                    if (is_numeric($item)) {
                        $mediaIds[] = (int)$item;
                    } elseif (is_array($item) && isset($item['id']) && is_numeric($item['id'])) {
                        $mediaIds[] = (int)$item['id'];
                    }
                }
            }
        }
        foreach ((array)($data['pool'] ?? $data['entry_pool'] ?? []) as $item) {
            if (is_numeric($item)) {
                $mediaIds[] = (int)$item;
            } elseif (is_array($item) && isset($item['id']) && is_numeric($item['id'])) {
                $mediaIds[] = (int)$item['id'];
            }
        }

        return array_values(array_unique($mediaIds));
    }

    private function upsertDiscoveryRow(PDO|MemoryPdo $conn, array $payload): void
    {
        (new QueryBuilder($conn))->table('media_list_discovery_index')->upsert(
            $payload,
            ['tenant_id', 'list_kind', 'list_id'],
            ['title', 'slug', 'description', 'visibility', 'cover_image_path', 'cover_entry_id', 'entries_count', 'anime_count', 'manga_count', 'like_count', 'updated_at']
        );
    }

    public function down(object $pdo): void
    {
        assert($pdo instanceof PDO || $pdo instanceof MemoryPdo || $pdo instanceof MigrationDatabase);
        $conn = $pdo instanceof MigrationDatabase ? $pdo->getPdo() : $pdo;

        $this->dropTableIfExists($pdo, 'media_list_likes');
        $this->dropTableIfExists($pdo, 'media_list_discovery_index');

        if ($this->hasTable($conn, 'permissions') && $this->hasTable($conn, 'role_permissions')) {
            $permId = (new QueryBuilder($conn))->table('permissions')->where('slug', 'media_lists.like')->value('id');
            if ($permId !== null) {
                (new QueryBuilder($conn))->table('role_permissions')->where('permission_id', (int)$permId)->delete();
                (new QueryBuilder($conn))->table('permissions')->where('id', (int)$permId)->delete();
            }
        }

        if ($this->hasTable($pdo, 'media_custom_lists')) {
            $this->dropColumn($pdo, 'media_custom_lists', 'cover_image_path');
            $this->dropColumn($pdo, 'media_custom_lists', 'cover_entry_id');
        }
    }
}
