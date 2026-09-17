<?php

declare(strict_types=1);

namespace App\Plugins\MediaLibraryPlugin\Infrastructure\Persistence;

use App\Database\Connection;
use App\Database\MemoryPdo;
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
        $stmt = $this->pdo->prepare('SELECT me.*, mi.tenant_id as mi_tenant_id, mi.type as mi_type, mi.format as mi_format, mi.status as mi_status, mi.season as mi_season, mi.season_year as mi_season_year, mi.title_romaji as mi_title_romaji, mi.title_english as mi_title_english, mi.title_native as mi_title_native, mi.synopsis as mi_synopsis, mi.cover_image as mi_cover_image, mi.banner_image as mi_banner_image, mi.episodes as mi_episodes, mi.chapters as mi_chapters, mi.volumes as mi_volumes, mi.duration as mi_duration, mi.average_score as mi_average_score, mi.popularity as mi_popularity, mi.is_adult as mi_is_adult, mi.mal_id as mi_mal_id, mi.kitsu_id as mi_kitsu_id, mi.mangadex_id as mi_mangadex_id, mi.mangaupdates_id as mi_mangaupdates_id, mi.anilist_id as mi_anilist_id, mi.extra_meta as mi_extra_meta, mi.created_at as mi_created_at, mi.updated_at as mi_updated_at FROM media_entries me LEFT JOIN media_items mi ON me.media_item_id = mi.id WHERE me.id = :id LIMIT 1');
        $stmt->execute(['id' => $id]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ? $this->hydrateWithItem($row) : null;
    }

    public function findByUserAndMedia(int $userId, int $mediaItemId, string $tenantId = 'default'): ?MediaEntry
    {
        $stmt = $this->pdo->prepare('SELECT me.*, mi.tenant_id as mi_tenant_id, mi.type as mi_type, mi.format as mi_format, mi.status as mi_status, mi.season as mi_season, mi.season_year as mi_season_year, mi.title_romaji as mi_title_romaji, mi.title_english as mi_title_english, mi.title_native as mi_title_native, mi.synopsis as mi_synopsis, mi.cover_image as mi_cover_image, mi.banner_image as mi_banner_image, mi.episodes as mi_episodes, mi.chapters as mi_chapters, mi.volumes as mi_volumes, mi.duration as mi_duration, mi.average_score as mi_average_score, mi.popularity as mi_popularity, mi.is_adult as mi_is_adult, mi.mal_id as mi_mal_id, mi.kitsu_id as mi_kitsu_id, mi.mangadex_id as mi_mangadex_id, mi.mangaupdates_id as mi_mangaupdates_id, mi.anilist_id as mi_anilist_id, mi.extra_meta as mi_extra_meta, mi.created_at as mi_created_at, mi.updated_at as mi_updated_at FROM media_entries me LEFT JOIN media_items mi ON me.media_item_id = mi.id WHERE me.tenant_id = :tenant_id AND me.user_id = :user_id AND me.media_item_id = :media_item_id LIMIT 1');
        $stmt->execute([
            'tenant_id' => $tenantId,
            'user_id' => $userId,
            'media_item_id' => $mediaItemId,
        ]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        return $row ? $this->hydrateWithItem($row) : null;
    }

    public function save(MediaEntry $entry): int
    {
        $stmt = $this->pdo->prepare('INSERT INTO media_entries (
            tenant_id, user_id, media_item_id, status, score,
            progress_episodes, progress_chapters, progress_volumes,
            start_date, finish_date, notes, is_private, rewatch_count,
            created_at, updated_at
        ) VALUES (
            :tenant_id, :user_id, :media_item_id, :status, :score,
            :progress_episodes, :progress_chapters, :progress_volumes,
            :start_date, :finish_date, :notes, :is_private, :rewatch_count,
            :created_at, :updated_at
        )');

        $stmt->execute(MediaEntryHydrator::toParams($entry));
        $id = (int)$this->pdo->lastInsertId();
        $entry->setId($id);

        return $id;
    }

    public function update(MediaEntry $entry): bool
    {
        if ($entry->getId() === null) {
            return false;
        }

        $stmt = $this->pdo->prepare('UPDATE media_entries SET
            tenant_id = :tenant_id,
            user_id = :user_id,
            media_item_id = :media_item_id,
            status = :status,
            score = :score,
            progress_episodes = :progress_episodes,
            progress_chapters = :progress_chapters,
            progress_volumes = :progress_volumes,
            start_date = :start_date,
            finish_date = :finish_date,
            notes = :notes,
            is_private = :is_private,
            rewatch_count = :rewatch_count,
            updated_at = :updated_at
            WHERE id = :id');

        $params = MediaEntryHydrator::toParams($entry);
        unset($params['created_at']);
        $params['id'] = $entry->getId();

        return $stmt->execute($params);
    }

    public function delete(int $id): bool
    {
        $stmt = $this->pdo->prepare('DELETE FROM media_entries WHERE id = :id');
        return $stmt->execute(['id' => $id]);
    }

    public function getUserLibrary(int $userId, string $tenantId = 'default', array $filters = []): array
    {
        [$whereSql, $params, $orderSql] = $this->buildFilterConditions($userId, $tenantId, $filters);

        $limitSql = '';
        if (isset($filters['per_page']) && (int)$filters['per_page'] > 0) {
            $perPage = (int)$filters['per_page'];
            $page = max(1, (int)($filters['page'] ?? 1));
            $offset = ($page - 1) * $perPage;
            $limitSql = " LIMIT {$perPage} OFFSET {$offset}";
        }

        $sql = "SELECT me.*, mi.tenant_id as mi_tenant_id, mi.type as mi_type, mi.format as mi_format, mi.status as mi_status, mi.season as mi_season, mi.season_year as mi_season_year, mi.title_romaji as mi_title_romaji, mi.title_english as mi_title_english, mi.title_native as mi_title_native, mi.synopsis as mi_synopsis, mi.cover_image as mi_cover_image, mi.banner_image as mi_banner_image, mi.episodes as mi_episodes, mi.chapters as mi_chapters, mi.volumes as mi_volumes, mi.duration as mi_duration, mi.average_score as mi_average_score, mi.popularity as mi_popularity, mi.is_adult as mi_is_adult, mi.mal_id as mi_mal_id, mi.kitsu_id as mi_kitsu_id, mi.mangadex_id as mi_mangadex_id, mi.mangaupdates_id as mi_mangaupdates_id, mi.anilist_id as mi_anilist_id, mi.extra_meta as mi_extra_meta, mi.created_at as mi_created_at, mi.updated_at as mi_updated_at FROM media_entries me LEFT JOIN media_items mi ON me.media_item_id = mi.id WHERE {$whereSql} {$orderSql}{$limitSql}";

        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        return array_map(fn(array $row): MediaEntry => $this->hydrateWithItem($row), $rows);
    }

    public function countUserLibrary(int $userId, string $tenantId = 'default', array $filters = []): int
    {
        [$whereSql, $params] = $this->buildFilterConditions($userId, $tenantId, $filters);

        $sql = "SELECT COUNT(*) FROM media_entries me LEFT JOIN media_items mi ON me.media_item_id = mi.id WHERE {$whereSql}";
        $stmt = $this->pdo->prepare($sql);
        $stmt->execute($params);

        return (int)$stmt->fetchColumn();
    }

    public function getUserStatistics(int $userId, string $tenantId = 'default'): array
    {
        return MediaEntryStatsCalculator::calculate($this->pdo, $userId, $tenantId);
    }

    private function buildFilterConditions(int $userId, string $tenantId, array $filters): array
    {
        $where = ['me.tenant_id = :tenant_id', 'me.user_id = :user_id'];
        $params = [
            'tenant_id' => $tenantId,
            'user_id' => $userId,
        ];

        if (!empty($filters['status'])) {
            $statusVal = $filters['status'] instanceof MediaLibraryStatus ? $filters['status']->value : (string)$filters['status'];
            $where[] = 'me.status = :status';
            $params['status'] = $statusVal;
        }

        if (!empty($filters['type'])) {
            $typeVal = $filters['type'] instanceof MediaType ? $filters['type']->value : (string)$filters['type'];
            $where[] = 'mi.type = :type';
            $params['type'] = $typeVal;
        }

        if (isset($filters['is_private'])) {
            $where[] = 'me.is_private = :is_private';
            $params['is_private'] = $filters['is_private'] ? 1 : 0;
        }

        if (!empty($filters['search'])) {
            $where[] = '(mi.title_romaji LIKE :search_romaji OR mi.title_english LIKE :search_english OR mi.title_native LIKE :search_native)';
            $searchVal = '%' . $filters['search'] . '%';
            $params['search_romaji'] = $searchVal;
            $params['search_english'] = $searchVal;
            $params['search_native'] = $searchVal;
        }

        $orderSql = 'ORDER BY me.updated_at DESC, me.id DESC';
        if (!empty($filters['order_by'])) {
            if ($filters['order_by'] === 'score_desc') {
                $orderSql = 'ORDER BY me.score DESC, me.updated_at DESC';
            } elseif ($filters['order_by'] === 'title_asc') {
                $orderSql = 'ORDER BY mi.title_romaji ASC';
            } elseif ($filters['order_by'] === 'progress_desc') {
                $orderSql = 'ORDER BY me.progress_episodes DESC, me.progress_chapters DESC, me.updated_at DESC';
            } elseif ($filters['order_by'] === 'updated_desc') {
                $orderSql = 'ORDER BY me.updated_at DESC, me.id DESC';
            }
        }

        return [implode(' AND ', $where), $params, $orderSql];
    }

    private function hydrateWithItem(array $row): MediaEntry
    {
        return MediaEntryHydrator::hydrateWithItem($row);
    }
}
