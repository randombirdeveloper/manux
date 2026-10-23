<?php

declare(strict_types=1);

namespace App\Plugins\MediaLibraryPlugin\Infrastructure\Persistence;

use App\Database\Connection;
use App\Database\MemoryPdo;
use App\Database\Query\QueryBuilder;
use App\Plugins\MediaLibraryPlugin\Domain\Entities\MediaCustomList;
use App\Plugins\MediaLibraryPlugin\Domain\Entities\MediaCustomListItem;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaVisibility;
use App\Plugins\MediaLibraryPlugin\Domain\Repositories\MediaCustomListRepositoryInterface;
use PDO;

class PdoMediaCustomListRepository implements MediaCustomListRepositoryInterface
{
    private const LIST_ITEM_COLUMNS = [
        'mcli.*',
        'mi.tenant_id as mi_tenant_id',
        'mi.type as mi_type',
        'mi.format as mi_format',
        'mi.status as mi_status',
        'mi.season as mi_season',
        'mi.season_year as mi_season_year',
        'mi.title_romaji as mi_title_romaji',
        'mi.title_english as mi_title_english',
        'mi.title_native as mi_title_native',
        'mi.synopsis as mi_synopsis',
        'mi.cover_image as mi_cover_image',
        'mi.banner_image as mi_banner_image',
        'mi.episodes as mi_episodes',
        'mi.chapters as mi_chapters',
        'mi.volumes as mi_volumes',
        'mi.duration as mi_duration',
        'mi.average_score as mi_average_score',
        'mi.popularity as mi_popularity',
        'mi.is_adult as mi_is_adult',
        'mi.mal_id as mi_mal_id',
        'mi.kitsu_id as mi_kitsu_id',
        'mi.mangadex_id as mi_mangadex_id',
        'mi.mangaupdates_id as mi_mangaupdates_id',
        'mi.anilist_id as mi_anilist_id',
        'mi.extra_meta as mi_extra_meta',
        'mi.created_at as mi_created_at',
        'mi.updated_at as mi_updated_at',
    ];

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
        $row = (new QueryBuilder($this->pdo))
            ->table('media_custom_lists')
            ->where('id', '=', $id)
            ->first();

        if (!$row) {
            return null;
        }

        $list = $this->hydrate($row);
        $list->setItems($this->getListItems($id));

        return $list;
    }

    public function findBySlug(string $slug, ?int $userId = null, string $tenantId = 'default'): ?MediaCustomList
    {
        $query = (new QueryBuilder($this->pdo))
            ->table('media_custom_lists')
            ->where('tenant_id', '=', $tenantId)
            ->where('slug', '=', $slug);

        if ($userId !== null && $userId > 0) {
            $query->where('user_id', '=', $userId);
        }

        $row = $query->first();

        if (!$row) {
            return null;
        }

        $list = $this->hydrate($row);
        $list->setItems($this->getListItems((int)$row['id']));

        return $list;
    }

    public function save(MediaCustomList $list): int
    {
        (new QueryBuilder($this->pdo))
            ->table('media_custom_lists')
            ->insert([
                'tenant_id' => $list->getTenantId(),
                'user_id' => $list->getUserId(),
                'title' => $list->getRawTitle(),
                'slug' => $list->getSlug(),
                'description' => $list->getRawDescription(),
                'visibility' => $list->getVisibility()->value,
                'is_ranked' => $list->isRanked() ? 1 : 0,
                'entries_count' => $list->getEntriesCount(),
                'cover_image_path' => $list->getCoverImagePath(),
                'cover_entry_id' => $list->getCoverEntryId(),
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

        (new QueryBuilder($this->pdo))
            ->table('media_custom_lists')
            ->where('id', '=', $list->getId())
            ->update([
                'tenant_id' => $list->getTenantId(),
                'user_id' => $list->getUserId(),
                'title' => $list->getRawTitle(),
                'slug' => $list->getSlug(),
                'description' => $list->getRawDescription(),
                'visibility' => $list->getVisibility()->value,
                'is_ranked' => $list->isRanked() ? 1 : 0,
                'entries_count' => $list->getEntriesCount(),
                'cover_image_path' => $list->getCoverImagePath(),
                'cover_entry_id' => $list->getCoverEntryId(),
                'updated_at' => $list->getUpdatedAt(),
            ]);

        return true;
    }

    public function delete(int $id): bool
    {
        (new QueryBuilder($this->pdo))
            ->table('media_custom_list_items')
            ->where('list_id', '=', $id)
            ->delete();

        (new QueryBuilder($this->pdo))
            ->table('media_custom_lists')
            ->where('id', '=', $id)
            ->delete();

        return true;
    }

    public function getUserLists(int $userId, string $tenantId = 'default', bool $includePrivate = false): array
    {
        $builder = (new QueryBuilder($this->pdo))
            ->table('media_custom_lists')
            ->where('tenant_id', '=', $tenantId)
            ->where('user_id', '=', $userId);

        if (!$includePrivate) {
            $builder->where('visibility', '=', MediaVisibility::PUBLIC->value);
        }

        $rows = $builder->orderBy('updated_at', 'desc')->orderBy('id', 'desc')->get();

        return array_map(fn (array $row): MediaCustomList => $this->hydrate($row), is_array($rows) ? $rows : []);
    }

    public function addItem(MediaCustomListItem $item): int
    {
        (new QueryBuilder($this->pdo))
            ->table('media_custom_list_items')
            ->insert([
                'list_id' => $item->getListId(),
                'media_item_id' => $item->getMediaItemId(),
                'position' => $item->getPosition(),
                'notes' => $item->getNotes(),
                'created_at' => $item->getCreatedAt(),
            ]);

        $id = (int)$this->pdo->lastInsertId();
        $item->setId($id);

        $count = (new QueryBuilder($this->pdo))
            ->table('media_custom_list_items')
            ->where('list_id', '=', $item->getListId())
            ->count();

        (new QueryBuilder($this->pdo))
            ->table('media_custom_lists')
            ->where('id', '=', $item->getListId())
            ->update([
                'entries_count' => $count,
                'updated_at' => date('Y-m-d H:i:s'),
            ]);

        return $id;
    }

    public function removeItem(int $listId, int $mediaItemId): bool
    {
        (new QueryBuilder($this->pdo))
            ->table('media_custom_list_items')
            ->where('list_id', '=', $listId)
            ->where('media_item_id', '=', $mediaItemId)
            ->delete();

        $count = (new QueryBuilder($this->pdo))
            ->table('media_custom_list_items')
            ->where('list_id', '=', $listId)
            ->count();

        (new QueryBuilder($this->pdo))
            ->table('media_custom_lists')
            ->where('id', '=', $listId)
            ->update([
                'entries_count' => $count,
                'updated_at' => date('Y-m-d H:i:s'),
            ]);

        return true;
    }

    public function reorderItems(int $listId, array $orderedMediaItemIds): bool
    {
        foreach ($orderedMediaItemIds as $position => $mediaItemId) {
            (new QueryBuilder($this->pdo))
                ->table('media_custom_list_items')
                ->where('list_id', '=', $listId)
                ->where('media_item_id', '=', (int)$mediaItemId)
                ->update([
                    'position' => (int)$position,
                ]);
        }

        return true;
    }

    public function getListItems(int $listId): array
    {
        $rows = (new QueryBuilder($this->pdo))
            ->table('media_custom_list_items', 'mcli')
            ->leftJoin('media_items', 'mcli.media_item_id', '=', 'mi.id', 'mi')
            ->select(self::LIST_ITEM_COLUMNS)
            ->where('mcli.list_id', '=', $listId)
            ->orderBy('mcli.position', 'asc')
            ->orderBy('mcli.id', 'asc')
            ->get();

        return array_map([MediaCustomListHydrator::class, 'hydrateItem'], is_array($rows) ? $rows : []);
    }

    private function hydrate(array $row): MediaCustomList
    {
        return MediaCustomListHydrator::hydrateList($row);
    }
}
