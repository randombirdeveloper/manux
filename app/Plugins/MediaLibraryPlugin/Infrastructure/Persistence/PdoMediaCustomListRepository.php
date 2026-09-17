<?php

declare(strict_types=1);

namespace App\Plugins\MediaLibraryPlugin\Infrastructure\Persistence;

use App\Database\Connection;
use App\Database\MemoryPdo;
use App\Plugins\MediaLibraryPlugin\Domain\Entities\MediaCustomList;
use App\Plugins\MediaLibraryPlugin\Domain\Entities\MediaCustomListItem;
use App\Plugins\MediaLibraryPlugin\Domain\Entities\MediaItem;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaFormat;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaSeason;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaStatus;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaType;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaVisibility;
use App\Plugins\MediaLibraryPlugin\Domain\Repositories\MediaCustomListRepositoryInterface;
use PDO;

class PdoMediaCustomListRepository implements MediaCustomListRepositoryInterface
{
    private PDO|MemoryPdo $pdo;

    public function __construct(?Connection $connection = null, PDO|MemoryPdo|null $pdo = null)
    {
        if ($pdo !== null) {
            $this->pdo = $pdo;
        } elseif ($connection !== null) {
            $this->pdo = $connection->getPdo();
        } elseif (function_exists('app') && app()->has(Connection::class)) {
            $this->pdo = app(Connection::class)->getPdo();
        } else {
            $this->pdo = (new Connection())->getPdo();
        }
    }

    public function findById(int $id): ?MediaCustomList
    {
        $stmt = $this->pdo->prepare('SELECT * FROM media_custom_lists WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return null;
        }

        $list = $this->hydrate($row);
        $list->setItems($this->getListItems($id));

        return $list;
    }

    public function findBySlug(string $slug, int $userId, string $tenantId = 'default'): ?MediaCustomList
    {
        $stmt = $this->pdo->prepare('SELECT * FROM media_custom_lists WHERE tenant_id = :tenant_id AND user_id = :user_id AND slug = :slug LIMIT 1');
        $stmt->execute([
            'tenant_id' => $tenantId,
            'user_id' => $userId,
            'slug' => $slug,
        ]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!$row) {
            return null;
        }

        $list = $this->hydrate($row);
        $list->setItems($this->getListItems((int)$row['id']));

        return $list;
    }

    public function save(MediaCustomList $list): int
    {
        $stmt = $this->pdo->prepare('INSERT INTO media_custom_lists (
            tenant_id, user_id, title, slug, description, visibility,
            is_ranked, entries_count, created_at, updated_at
        ) VALUES (
            :tenant_id, :user_id, :title, :slug, :description, :visibility,
            :is_ranked, :entries_count, :created_at, :updated_at
        )');

        $stmt->execute([
            'tenant_id' => $list->getTenantId(),
            'user_id' => $list->getUserId(),
            'title' => $list->getTitle(),
            'slug' => $list->getSlug(),
            'description' => $list->getDescription(),
            'visibility' => $list->getVisibility()->value,
            'is_ranked' => $list->isRanked() ? 1 : 0,
            'entries_count' => $list->getEntriesCount(),
            'created_at' => $list->getCreatedAt(),
            'updated_at' => $list->getUpdatedAt(),
        ]);

        $id = (int)$this->pdo->lastInsertId();
        $list->setId($id);

        return $id;
    }

    public function update(MediaCustomList $list): bool
    {
        if ($list->getId() === null) {
            return false;
        }

        $stmt = $this->pdo->prepare('UPDATE media_custom_lists SET
            tenant_id = :tenant_id,
            user_id = :user_id,
            title = :title,
            slug = :slug,
            description = :description,
            visibility = :visibility,
            is_ranked = :is_ranked,
            entries_count = :entries_count,
            updated_at = :updated_at
            WHERE id = :id');

        return $stmt->execute([
            'id' => $list->getId(),
            'tenant_id' => $list->getTenantId(),
            'user_id' => $list->getUserId(),
            'title' => $list->getTitle(),
            'slug' => $list->getSlug(),
            'description' => $list->getDescription(),
            'visibility' => $list->getVisibility()->value,
            'is_ranked' => $list->isRanked() ? 1 : 0,
            'entries_count' => $list->getEntriesCount(),
            'updated_at' => $list->getUpdatedAt(),
        ]);
    }

    public function delete(int $id): bool
    {
        $stmtItems = $this->pdo->prepare('DELETE FROM media_custom_list_items WHERE list_id = :list_id');
        $stmtItems->execute(['list_id' => $id]);

        $stmt = $this->pdo->prepare('DELETE FROM media_custom_lists WHERE id = :id');
        return $stmt->execute(['id' => $id]);
    }

    public function getUserLists(int $userId, string $tenantId = 'default', bool $includePrivate = false): array
    {
        $sql = 'SELECT * FROM media_custom_lists WHERE tenant_id = :tenant_id AND user_id = :user_id';
        $params = [
            'tenant_id' => $tenantId,
            'user_id' => $userId,
        ];

        if (!$includePrivate) {
            $sql .= ' AND visibility = :visibility';
            $params['visibility'] = MediaVisibility::PUBLIC->value;
        }

        $sql .= ' ORDER BY updated_at DESC, id DESC';

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return array_map(fn(array $row): MediaCustomList => $this->hydrate($row), $rows);
    }

    public function addItem(MediaCustomListItem $item): int
    {
        $stmt = $this->pdo->prepare('INSERT INTO media_custom_list_items (
            list_id, media_item_id, position, notes, created_at
        ) VALUES (
            :list_id, :media_item_id, :position, :notes, :created_at
        )');

        $stmt->execute([
            'list_id' => $item->getListId(),
            'media_item_id' => $item->getMediaItemId(),
            'position' => $item->getPosition(),
            'notes' => $item->getNotes(),
            'created_at' => $item->getCreatedAt(),
        ]);

        $id = (int)$this->pdo->lastInsertId();
        $item->setId($id);

        $updateCountStmt = $this->pdo->prepare('UPDATE media_custom_lists SET entries_count = (SELECT COUNT(*) FROM media_custom_list_items WHERE list_id = :list_id), updated_at = :updated_at WHERE id = :id');
        $updateCountStmt->execute([
            'list_id' => $item->getListId(),
            'updated_at' => date('Y-m-d H:i:s'),
            'id' => $item->getListId(),
        ]);

        return $id;
    }

    public function removeItem(int $listId, int $mediaItemId): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM media_custom_list_items WHERE list_id = :list_id AND media_item_id = :media_item_id');
        $result = $stmt->execute([
            'list_id' => $listId,
            'media_item_id' => $mediaItemId,
        ]);

        if ($result) {
            $updateCountStmt = $this->pdo->prepare('UPDATE media_custom_lists SET entries_count = (SELECT COUNT(*) FROM media_custom_list_items WHERE list_id = :list_id), updated_at = :updated_at WHERE id = :id');
            $updateCountStmt->execute([
                'list_id' => $listId,
                'updated_at' => date('Y-m-d H:i:s'),
                'id' => $listId,
            ]);
        }

        return $result;
    }

    public function reorderItems(int $listId, array $orderedMediaItemIds): bool
    {
        $stmt = $this->pdo->prepare('UPDATE media_custom_list_items SET position = :position WHERE list_id = :list_id AND media_item_id = :media_item_id');

        foreach ($orderedMediaItemIds as $position => $mediaItemId) {
            $stmt->execute([
                'position' => (int)$position,
                'list_id' => $listId,
                'media_item_id' => (int)$mediaItemId,
            ]);
        }

        return true;
    }

    public function getListItems(int $listId): array
    {
        $stmt = $this->pdo->prepare('SELECT mcli.*, mi.tenant_id as mi_tenant_id, mi.type as mi_type, mi.format as mi_format, mi.status as mi_status, mi.season as mi_season, mi.season_year as mi_season_year, mi.title_romaji as mi_title_romaji, mi.title_english as mi_title_english, mi.title_native as mi_title_native, mi.synopsis as mi_synopsis, mi.cover_image as mi_cover_image, mi.banner_image as mi_banner_image, mi.episodes as mi_episodes, mi.chapters as mi_chapters, mi.volumes as mi_volumes, mi.duration as mi_duration, mi.average_score as mi_average_score, mi.popularity as mi_popularity, mi.is_adult as mi_is_adult, mi.mal_id as mi_mal_id, mi.kitsu_id as mi_kitsu_id, mi.mangadex_id as mi_mangadex_id, mi.mangaupdates_id as mi_mangaupdates_id, mi.anilist_id as mi_anilist_id, mi.extra_meta as mi_extra_meta, mi.created_at as mi_created_at, mi.updated_at as mi_updated_at FROM media_custom_list_items mcli LEFT JOIN media_items mi ON mcli.media_item_id = mi.id WHERE mcli.list_id = :list_id ORDER BY mcli.position ASC, mcli.id ASC');
        $stmt->execute(['list_id' => $listId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return array_map([MediaCustomListHydrator::class, 'hydrateItem'], $rows);
    }

    private function hydrate(array $row): MediaCustomList
    {
        return MediaCustomListHydrator::hydrateList($row);
    }
}
