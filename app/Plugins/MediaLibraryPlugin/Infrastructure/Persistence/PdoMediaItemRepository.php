<?php

declare(strict_types=1);

namespace App\Plugins\MediaLibraryPlugin\Infrastructure\Persistence;

use App\Database\Connection;
use App\Database\MemoryPdo;
use App\Database\Query\QueryBuilder;
use App\Plugins\MediaLibraryPlugin\Domain\Entities\MediaItem;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaFormat;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaSeason;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaStatus;
use App\Plugins\MediaLibraryPlugin\Domain\Enums\MediaType;
use App\Plugins\MediaLibraryPlugin\Domain\Repositories\MediaItemRepositoryInterface;
use PDO;

class PdoMediaItemRepository implements MediaItemRepositoryInterface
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

    public function findById(int $id): ?MediaItem
    {
        $row = (new QueryBuilder($this->pdo))
            ->table('media_items')
            ->where('id', '=', $id)
            ->first();

        return $row ? $this->hydrate($row) : null;
    }

    public function findByMalId(int $malId, string $type): ?MediaItem
    {
        $row = (new QueryBuilder($this->pdo))
            ->table('media_items')
            ->where('mal_id', '=', $malId)
            ->where('type', '=', $type)
            ->first();

        return $row ? $this->hydrate($row) : null;
    }

    public function findByKitsuId(string $kitsuId, string $type): ?MediaItem
    {
        $row = (new QueryBuilder($this->pdo))
            ->table('media_items')
            ->where('kitsu_id', '=', $kitsuId)
            ->where('type', '=', $type)
            ->first();

        return $row ? $this->hydrate($row) : null;
    }

    public function findByMangadexId(string $mangadexId): ?MediaItem
    {
        $row = (new QueryBuilder($this->pdo))
            ->table('media_items')
            ->where('mangadex_id', '=', $mangadexId)
            ->first();

        return $row ? $this->hydrate($row) : null;
    }

    public function findByMangaupdatesId(string $mangaupdatesId): ?MediaItem
    {
        $row = (new QueryBuilder($this->pdo))
            ->table('media_items')
            ->where('mangaupdates_id', '=', $mangaupdatesId)
            ->first();

        return $row ? $this->hydrate($row) : null;
    }

    public function save(MediaItem $item): int
    {
        (new QueryBuilder($this->pdo))
            ->table('media_items')
            ->insert(MediaItemHydrator::toParams($item));

        $id = (int)$this->pdo->lastInsertId();
        $item->setId($id);

        return $id;
    }

    public function update(MediaItem $item): bool
    {
        if ($item->getId() === null) {
            return false;
        }

        $params = MediaItemHydrator::toParams($item);
        unset($params['created_at']);
        unset($params['id']);

        (new QueryBuilder($this->pdo))
            ->table('media_items')
            ->where('id', '=', $item->getId())
            ->update($params);

        return true;
    }

    public function delete(int $id): bool
    {
        (new QueryBuilder($this->pdo))
            ->table('media_items')
            ->where('id', '=', $id)
            ->delete();

        return true;
    }

    public function paginate(string $tenantId = 'default', int $page = 1, int $perPage = 20, array $filters = []): array
    {
        $offset = max(0, ($page - 1) * $perPage);
        $builder = (new QueryBuilder($this->pdo))
            ->table('media_items')
            ->where('tenant_id', '=', $tenantId);

        $this->applyItemFilters($builder, $filters);

        $rows = $builder->offset($offset)->limit($perPage)->get();

        return array_map(fn (array $row): MediaItem => $this->hydrate($row), is_array($rows) ? $rows : []);
    }

    public function count(string $tenantId = 'default', array $filters = []): int
    {
        $builder = (new QueryBuilder($this->pdo))
            ->table('media_items')
            ->where('tenant_id', '=', $tenantId);

        $this->applyItemFilters($builder, $filters);

        return $builder->count();
    }

    private function applyItemFilters(QueryBuilder $builder, array $filters): void
    {
        if (!empty($filters['type'])) {
            $builder->where('type', '=', $filters['type']);
        }

        if (!empty($filters['format'])) {
            $builder->where('format', '=', $filters['format']);
        }

        if (!empty($filters['status'])) {
            $builder->where('status', '=', $filters['status']);
        }

        if (!empty($filters['season'])) {
            $builder->where('season', '=', $filters['season']);
        }

        if (!empty($filters['season_year'])) {
            $builder->where('season_year', '=', (int)$filters['season_year']);
        }

        if (isset($filters['is_adult'])) {
            $builder->where('is_adult', '=', $filters['is_adult'] ? 1 : 0);
        }

        if (!empty($filters['search'])) {
            $searchVal = '%' . $filters['search'] . '%';
            $builder->where(function (QueryBuilder $q) use ($searchVal) {
                $q->where('title_romaji', 'LIKE', $searchVal)
                  ->orWhere('title_english', 'LIKE', $searchVal)
                  ->orWhere('title_native', 'LIKE', $searchVal);
            });
        }

        $orderBy = $filters['order_by'] ?? null;
        if ($orderBy === 'score') {
            $builder->orderBy('average_score', 'desc')->orderBy('popularity', 'desc');
        } elseif ($orderBy === 'title') {
            $builder->orderBy('title_romaji', 'asc');
        } elseif ($orderBy === 'newest') {
            $builder->orderBy('created_at', 'desc')->orderBy('id', 'desc');
        } else {
            $builder->orderBy('popularity', 'desc')->orderBy('average_score', 'desc')->orderBy('id', 'desc');
        }
    }

    private function hydrate(array $row): MediaItem
    {
        return MediaItemHydrator::hydrate($row);
    }
}
