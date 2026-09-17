<?php

declare(strict_types=1);

namespace App\Plugins\MediaLibraryPlugin\Infrastructure\Persistence;

use App\Database\Connection;
use App\Database\MemoryPdo;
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
        $stmt = $this->pdo->prepare('SELECT * FROM media_items WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ? $this->hydrate($row) : null;
    }

    public function findByMalId(int $malId, string $type): ?MediaItem
    {
        $stmt = $this->pdo->prepare('SELECT * FROM media_items WHERE mal_id = :mal_id AND type = :type LIMIT 1');
        $stmt->execute(['mal_id' => $malId, 'type' => $type]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ? $this->hydrate($row) : null;
    }

    public function findByKitsuId(string $kitsuId, string $type): ?MediaItem
    {
        $stmt = $this->pdo->prepare('SELECT * FROM media_items WHERE kitsu_id = :kitsu_id AND type = :type LIMIT 1');
        $stmt->execute(['kitsu_id' => $kitsuId, 'type' => $type]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ? $this->hydrate($row) : null;
    }

    public function findByMangadexId(string $mangadexId): ?MediaItem
    {
        $stmt = $this->pdo->prepare('SELECT * FROM media_items WHERE mangadex_id = :mangadex_id LIMIT 1');
        $stmt->execute(['mangadex_id' => $mangadexId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ? $this->hydrate($row) : null;
    }

    public function findByMangaupdatesId(string $mangaupdatesId): ?MediaItem
    {
        $stmt = $this->pdo->prepare('SELECT * FROM media_items WHERE mangaupdates_id = :mangaupdates_id LIMIT 1');
        $stmt->execute(['mangaupdates_id' => $mangaupdatesId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ? $this->hydrate($row) : null;
    }

    public function save(MediaItem $item): int
    {
        $stmt = $this->pdo->prepare('INSERT INTO media_items (
            tenant_id, type, format, status, season, season_year,
            title_romaji, title_english, title_native, synopsis, cover_image, banner_image,
            episodes, chapters, volumes, duration, average_score, popularity, is_adult,
            mal_id, kitsu_id, mangadex_id, mangaupdates_id, anilist_id, extra_meta, created_at, updated_at
        ) VALUES (
            :tenant_id, :type, :format, :status, :season, :season_year,
            :title_romaji, :title_english, :title_native, :synopsis, :cover_image, :banner_image,
            :episodes, :chapters, :volumes, :duration, :average_score, :popularity, :is_adult,
            :mal_id, :kitsu_id, :mangadex_id, :mangaupdates_id, :anilist_id, :extra_meta, :created_at, :updated_at
        )');

        $stmt->execute(MediaItemHydrator::toParams($item));
        $id = (int)$this->pdo->lastInsertId();
        $item->setId($id);

        return $id;
    }

    public function update(MediaItem $item): bool
    {
        if ($item->getId() === null) {
            return false;
        }

        $stmt = $this->pdo->prepare('UPDATE media_items SET
            tenant_id = :tenant_id,
            type = :type,
            format = :format,
            status = :status,
            season = :season,
            season_year = :season_year,
            title_romaji = :title_romaji,
            title_english = :title_english,
            title_native = :title_native,
            synopsis = :synopsis,
            cover_image = :cover_image,
            banner_image = :banner_image,
            episodes = :episodes,
            chapters = :chapters,
            volumes = :volumes,
            duration = :duration,
            average_score = :average_score,
            popularity = :popularity,
            is_adult = :is_adult,
            mal_id = :mal_id,
            kitsu_id = :kitsu_id,
            mangadex_id = :mangadex_id,
            mangaupdates_id = :mangaupdates_id,
            anilist_id = :anilist_id,
            extra_meta = :extra_meta,
            updated_at = :updated_at
            WHERE id = :id');

        $params = MediaItemHydrator::toParams($item);
        unset($params['created_at']);
        $params['id'] = $item->getId();

        return $stmt->execute($params);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM media_items WHERE id = :id');
        return $stmt->execute(['id' => $id]);
    }

    public function paginate(string $tenantId = 'default', int $page = 1, int $perPage = 20, array $filters = []): array
    {
        $offset = max(0, ($page - 1) * $perPage);
        [$whereSql, $params, $orderSql] = $this->buildFilterConditions($tenantId, $filters);

        $sql = "SELECT * FROM media_items WHERE {$whereSql} {$orderSql} LIMIT {$perPage} OFFSET {$offset}";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return array_map(fn(array $row): MediaItem => $this->hydrate($row), $rows);
    }

    public function count(string $tenantId = 'default', array $filters = []): int
    {
        [$whereSql, $params] = $this->buildFilterConditions($tenantId, $filters);

        $sql = "SELECT COUNT(*) FROM media_items WHERE {$whereSql}";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return (int)$stmt->fetchColumn();
    }

    private function buildFilterConditions(string $tenantId, array $filters): array
    {
        $where = ['tenant_id = :tenant_id'];
        $params = ['tenant_id' => $tenantId];

        if (!empty($filters['type'])) {
            $where[] = 'type = :type';
            $params['type'] = $filters['type'];
        }

        if (!empty($filters['format'])) {
            $where[] = 'format = :format';
            $params['format'] = $filters['format'];
        }

        if (!empty($filters['status'])) {
            $where[] = 'status = :status';
            $params['status'] = $filters['status'];
        }

        if (!empty($filters['season'])) {
            $where[] = 'season = :season';
            $params['season'] = $filters['season'];
        }

        if (!empty($filters['season_year'])) {
            $where[] = 'season_year = :season_year';
            $params['season_year'] = (int)$filters['season_year'];
        }

        if (isset($filters['is_adult'])) {
            $where[] = 'is_adult = :is_adult';
            $params['is_adult'] = $filters['is_adult'] ? 1 : 0;
        }

        if (!empty($filters['search'])) {
            $where[] = '(title_romaji LIKE :search_romaji OR title_english LIKE :search_english OR title_native LIKE :search_native)';
            $searchVal = '%' . $filters['search'] . '%';
            $params['search_romaji'] = $searchVal;
            $params['search_english'] = $searchVal;
            $params['search_native'] = $searchVal;
        }

        $orderSql = 'ORDER BY popularity DESC, average_score DESC, id DESC';
        if (!empty($filters['order_by'])) {
            if ($filters['order_by'] === 'score') {
                $orderSql = 'ORDER BY average_score DESC, popularity DESC';
            } elseif ($filters['order_by'] === 'title') {
                $orderSql = 'ORDER BY title_romaji ASC';
            } elseif ($filters['order_by'] === 'newest') {
                $orderSql = 'ORDER BY created_at DESC, id DESC';
            }
        }

        return [implode(' AND ', $where), $params, $orderSql];
    }

    private function hydrate(array $row): MediaItem
    {
        return MediaItemHydrator::hydrate($row);
    }
}
