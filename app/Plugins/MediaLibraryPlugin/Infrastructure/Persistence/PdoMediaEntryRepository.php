<?php

declare(strict_types=1);

namespace App\Plugins\MediaLibraryPlugin\Infrastructure\Persistence;

use App\Database\Connection;
use App\Database\MemoryPdo;
use App\Database\Query\QueryBuilder;
use App\Plugins\MediaLibraryPlugin\Domain\Entities\MediaEntry;
use App\Plugins\MediaLibraryPlugin\Domain\Entities\MediaItem;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaFormat;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaLibraryStatus;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaSeason;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaStatus;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaType;
use App\Plugins\MediaLibraryPlugin\Domain\Repositories\MediaEntryRepositoryInterface;
use PDO;

class PdoMediaEntryRepository implements MediaEntryRepositoryInterface
{
    private const ENTRY_WITH_ITEM_COLUMNS = [
        'me.*',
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

    public function findById(int $id): ?MediaEntry
    {
        $row = (new QueryBuilder($this->pdo))
            ->table('media_entries', 'me')
            ->leftJoin('media_items', 'me.media_item_id', '=', 'mi.id', 'mi')
            ->select(self::ENTRY_WITH_ITEM_COLUMNS)
            ->where('me.id', '=', $id)
            ->first();

        return $row ? $this->hydrateWithItem($row) : null;
    }

    public function findByUserAndMedia(int $userId, int $mediaItemId, string $tenantId = 'default'): ?MediaEntry
    {
        $row = (new QueryBuilder($this->pdo))
            ->table('media_entries', 'me')
            ->leftJoin('media_items', 'me.media_item_id', '=', 'mi.id', 'mi')
            ->select(self::ENTRY_WITH_ITEM_COLUMNS)
            ->where('me.tenant_id', '=', $tenantId)
            ->where('me.user_id', '=', $userId)
            ->where('me.media_item_id', '=', $mediaItemId)
            ->first();

        return $row ? $this->hydrateWithItem($row) : null;
    }

    public function save(MediaEntry $entry): int
    {
        (new QueryBuilder($this->pdo))
            ->table('media_entries')
            ->insert(MediaEntryHydrator::toParams($entry));

        $id = (int)$this->pdo->lastInsertId();
        $entry->setId($id);

        return $id;
    }

    public function update(MediaEntry $entry): bool
    {
        if ($entry->getId() === null) {
            return false;
        }

        $params = MediaEntryHydrator::toParams($entry);
        unset($params['created_at']);
        unset($params['id']);

        (new QueryBuilder($this->pdo))
            ->table('media_entries')
            ->where('id', '=', $entry->getId())
            ->update($params);

        return true;
    }

    public function delete(int $id): bool
    {
        (new QueryBuilder($this->pdo))
            ->table('media_entries')
            ->where('id', '=', $id)
            ->delete();

        return true;
    }

    public function getUserLibrary(int $userId, string $tenantId = 'default', array $filters = []): array
    {
        $builder = (new QueryBuilder($this->pdo))
            ->table('media_entries', 'me')
            ->leftJoin('media_items', 'me.media_item_id', '=', 'mi.id', 'mi')
            ->select(self::ENTRY_WITH_ITEM_COLUMNS)
            ->where('me.tenant_id', '=', $tenantId)
            ->where('me.user_id', '=', $userId);

        $this->applyLibraryFilters($builder, $filters);

        if (isset($filters['per_page']) && (int)$filters['per_page'] > 0) {
            $perPage = (int)$filters['per_page'];
            $page = max(1, (int)($filters['page'] ?? 1));
            $offset = ($page - 1) * $perPage;
            $builder->offset($offset)->limit($perPage);
        }

        $rows = $builder->get();

        return array_map(fn (array $row): MediaEntry => $this->hydrateWithItem($row), is_array($rows) ? $rows : []);
    }

    public function countUserLibrary(int $userId, string $tenantId = 'default', array $filters = []): int
    {
        $builder = (new QueryBuilder($this->pdo))
            ->table('media_entries', 'me')
            ->leftJoin('media_items', 'me.media_item_id', '=', 'mi.id', 'mi')
            ->where('me.tenant_id', '=', $tenantId)
            ->where('me.user_id', '=', $userId);

        $this->applyLibraryFilterConditions($builder, $filters);

        return $builder->count();
    }

    public function getUserStatistics(int $userId, string $tenantId = 'default'): array
    {
        return MediaEntryStatsCalculator::calculate($this->pdo, $userId, $tenantId);
    }

    private function applyLibraryFilterConditions(QueryBuilder $builder, array $filters): void
    {
        if (!empty($filters['status'])) {
            $statusVal = $filters['status'] instanceof MediaLibraryStatus ? $filters['status']->value : (string)$filters['status'];
            $builder->where('me.status', '=', $statusVal);
        }

        if (!empty($filters['type'])) {
            $typeVal = $filters['type'] instanceof MediaType ? $filters['type']->value : (string)$filters['type'];
            $builder->where('mi.type', '=', $typeVal);
        }

        if (isset($filters['is_private'])) {
            $builder->where('me.is_private', '=', $filters['is_private'] ? 1 : 0);
        }

        if (!empty($filters['search'])) {
            $searchVal = '%' . $filters['search'] . '%';
            $builder->where(function (QueryBuilder $q) use ($searchVal) {
                $q->where('mi.title_romaji', 'LIKE', $searchVal)
                  ->orWhere('mi.title_english', 'LIKE', $searchVal)
                  ->orWhere('mi.title_native', 'LIKE', $searchVal);
            });
        }
    }

    private function applyLibraryFilters(QueryBuilder $builder, array $filters): void
    {
        $this->applyLibraryFilterConditions($builder, $filters);

        $orderBy = $filters['order_by'] ?? null;
        if ($orderBy === 'score_desc') {
            $builder->orderBy('me.score', 'desc')->orderBy('me.updated_at', 'desc');
        } elseif ($orderBy === 'title_asc') {
            $builder->orderBy('mi.title_romaji', 'asc');
        } elseif ($orderBy === 'progress_desc') {
            $builder->orderBy('me.progress_episodes', 'desc')
                    ->orderBy('me.progress_chapters', 'desc')
                    ->orderBy('me.updated_at', 'desc');
        } else {
            $builder->orderBy('me.updated_at', 'desc')->orderBy('me.id', 'desc');
        }
    }

    private function hydrateWithItem(array $row): MediaEntry
    {
        return MediaEntryHydrator::hydrateWithItem($row);
    }
}
