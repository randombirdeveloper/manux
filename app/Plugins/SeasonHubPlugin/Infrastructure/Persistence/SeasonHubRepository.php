<?php

declare(strict_types=1);

namespace App\Plugins\SeasonHubPlugin\Infrastructure\Persistence;

use App\Database\Connection;
use App\Database\Query\QueryBuilder;
use PDO;

final class SeasonHubRepository
{
    private Connection $connection;

    public function __construct(Connection|PDO|null $connection = null)
    {
        if ($connection instanceof Connection) {
            $this->connection = $connection;
        } elseif ($connection instanceof PDO) {
            $this->connection = new Connection($connection);
        } else {
            $this->connection = Connection::getSharedInstance() ?? new Connection();
        }
    }

    public function getCurrentSeason(string $tenantId = 'default'): ?array
    {
        $row = (new QueryBuilder($this->connection))
            ->table('anime_seasons')
            ->where('tenant_id', '=', $tenantId)
            ->where('is_current', '=', 1)
            ->orderBy('year', 'desc')
            ->orderBy('id', 'desc')
            ->first();

        if (is_array($row)) {
            return $row;
        }

        $fallback = (new QueryBuilder($this->connection))
            ->table('anime_seasons')
            ->where('tenant_id', '=', $tenantId)
            ->orderBy('year', 'desc')
            ->orderBy('id', 'desc')
            ->first();

        return is_array($fallback) ? $fallback : null;
    }

    public function createSeason(array $data, string $tenantId = 'default'): array
    {
        $year = (int)($data['year'] ?? date('Y'));
        $seasonName = strtolower(trim((string)($data['season_name'] ?? 'spring')));
        $title = trim((string)($data['title'] ?? ucfirst($seasonName) . ' ' . $year));
        $startDate = !empty($data['start_date']) ? (string)$data['start_date'] : null;
        $endDate = !empty($data['end_date']) ? (string)$data['end_date'] : null;
        $isCurrent = !empty($data['is_current']) ? 1 : 0;

        if ($isCurrent === 1) {
            (new QueryBuilder($this->connection))
                ->table('anime_seasons')
                ->where('tenant_id', '=', $tenantId)
                ->update(['is_current' => 0]);
        }

        $now = date('Y-m-d H:i:s');
        $id = (new QueryBuilder($this->connection))
            ->table('anime_seasons')
            ->insertGetId([
                'tenant_id' => $tenantId,
                'year' => $year,
                'season_name' => $seasonName,
                'title' => $title,
                'start_date' => $startDate,
                'end_date' => $endDate,
                'is_current' => $isCurrent,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

        return [
            'id' => (int)$id,
            'tenant_id' => $tenantId,
            'year' => $year,
            'season_name' => $seasonName,
            'title' => $title,
            'is_current' => $isCurrent,
        ];
    }

    public function addSchedule(int $seasonId, array $data, string $tenantId = 'default'): array
    {
        $mediaId = (int)($data['media_id'] ?? 0);
        $title = (string)($data['title'] ?? '');
        $romajiTitle = !empty($data['romaji_title']) ? (string)$data['romaji_title'] : null;
        $broadcastDay = strtolower(trim((string)($data['broadcast_day'] ?? 'sunday')));
        $broadcastTime = trim((string)($data['broadcast_time'] ?? '00:00'));
        $totalEpisodes = isset($data['total_episodes']) ? (int)$data['total_episodes'] : null;
        $currentEpisode = (int)($data['current_episode'] ?? 0);
        $status = trim((string)($data['status'] ?? 'airing'));
        $bannerUrl = !empty($data['banner_url']) ? (string)$data['banner_url'] : null;
        $synopsis = !empty($data['synopsis']) ? (string)$data['synopsis'] : null;

        $now = date('Y-m-d H:i:s');
        $id = (new QueryBuilder($this->connection))
            ->table('anime_airing_schedules')
            ->insertGetId([
                'tenant_id' => $tenantId,
                'season_id' => $seasonId,
                'media_id' => $mediaId,
                'title' => $title,
                'romaji_title' => $romajiTitle,
                'broadcast_day' => $broadcastDay,
                'broadcast_time' => $broadcastTime,
                'total_episodes' => $totalEpisodes,
                'current_episode' => $currentEpisode,
                'status' => $status,
                'banner_url' => $bannerUrl,
                'synopsis' => $synopsis,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

        return [
            'id' => (int)$id,
            'season_id' => $seasonId,
            'title' => $title,
            'broadcast_day' => $broadcastDay,
            'broadcast_time' => $broadcastTime,
        ];
    }

    public function getSeasonSchedules(int $seasonId, string $tenantId = 'default'): array
    {
        $rows = (new QueryBuilder($this->connection))
            ->table('anime_airing_schedules')
            ->where('season_id', '=', $seasonId)
            ->where('tenant_id', '=', $tenantId)
            ->orderBy('broadcast_time', 'asc')
            ->orderBy('title', 'asc')
            ->get();

        return is_array($rows) ? $rows : [];
    }

    public function getUserWatchlistSchedules(int $seasonId, int $userId, string $tenantId = 'default'): array
    {
        $rows = (new QueryBuilder($this->connection))
            ->table('anime_airing_schedules', 's')
            ->join('user_anime_watchlist', 's.id', '=', 'w.schedule_id', 'w')
            ->select('s.*')
            ->where('s.season_id', '=', $seasonId)
            ->where('s.tenant_id', '=', $tenantId)
            ->where('w.user_id', '=', $userId)
            ->whereIn('w.watch_status', ['watching', 'plan_to_watch'])
            ->get();

        return is_array($rows) ? $rows : [];
    }

    public function saveWatchlistEntry(int $userId, int $scheduleId, string $status, int $progress, ?int $score, ?string $notes, string $tenantId = 'default'): int
    {
        $existing = (new QueryBuilder($this->connection))
            ->table('user_anime_watchlist')
            ->select('id')
            ->where('tenant_id', '=', $tenantId)
            ->where('user_id', '=', $userId)
            ->where('schedule_id', '=', $scheduleId)
            ->first();

        $now = date('Y-m-d H:i:s');
        if (is_array($existing) && isset($existing['id'])) {
            (new QueryBuilder($this->connection))
                ->table('user_anime_watchlist')
                ->where('id', '=', (int)$existing['id'])
                ->update([
                    'watch_status' => $status,
                    'progress_episode' => max(0, $progress),
                    'score' => $score !== null ? max(1, min(10, $score)) : null,
                    'notes' => $notes,
                    'updated_at' => $now,
                ]);

            return (int)$existing['id'];
        }

        $id = (new QueryBuilder($this->connection))
            ->table('user_anime_watchlist')
            ->insertGetId([
                'tenant_id' => $tenantId,
                'user_id' => $userId,
                'schedule_id' => $scheduleId,
                'watch_status' => $status,
                'progress_episode' => max(0, $progress),
                'score' => $score !== null ? max(1, min(10, $score)) : null,
                'notes' => $notes,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

        return (int)$id;
    }

    public function getUserWatchlist(int $userId, ?string $status = null, string $tenantId = 'default'): array
    {
        $builder = (new QueryBuilder($this->connection))
            ->table('user_anime_watchlist', 'w')
            ->join('anime_airing_schedules', 'w.schedule_id', '=', 's.id', 's')
            ->select(
                'w.*',
                's.title',
                's.broadcast_day',
                's.broadcast_time',
                's.total_episodes',
                's.current_episode',
                's.banner_url'
            )
            ->where('w.user_id', '=', $userId)
            ->where('w.tenant_id', '=', $tenantId);

        if ($status !== null && $status !== '') {
            $builder->where('w.watch_status', '=', $status);
        }

        $rows = $builder->orderBy('w.updated_at', 'desc')->get();

        return is_array($rows) ? $rows : [];
    }
}
