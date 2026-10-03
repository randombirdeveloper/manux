<?php

declare(strict_types=1);

namespace App\Plugins\SeasonHubPlugin\Services;

use App\Plugins\SeasonHubPlugin\Infrastructure\Persistence\SeasonHubRepository;

final class SeasonHubService
{
    private SeasonHubRepository $repository;

    public function __construct(?SeasonHubRepository $repository = null)
    {
        $this->repository = $repository ?? new SeasonHubRepository();
    }

    public function getCurrentSeason(string $tenantId = 'default'): ?array
    {
        return $this->repository->getCurrentSeason($tenantId);
    }

    public function createSeason(array $data, string $tenantId = 'default'): array
    {
        return $this->repository->createSeason($data, $tenantId);
    }

    public function addSchedule(int $seasonId, array $data, string $tenantId = 'default'): array
    {
        $title = trim((string)($data['title'] ?? ''));
        if ($title === '') {
            throw new \InvalidArgumentException('validation.required');
        }

        return $this->repository->addSchedule($seasonId, $data, $tenantId);
    }

    public function getScheduleByDay(int $seasonId, string $tenantId = 'default'): array
    {
        $rows = $this->repository->getSeasonSchedules($seasonId, $tenantId);

        $grouped = [
            'monday' => [],
            'tuesday' => [],
            'wednesday' => [],
            'thursday' => [],
            'friday' => [],
            'saturday' => [],
            'sunday' => [],
        ];

        foreach ($rows as $row) {
            $day = strtolower((string)$row['broadcast_day']);
            if (isset($grouped[$day])) {
                $grouped[$day][] = $row;
            } else {
                $grouped['sunday'][] = $row;
            }
        }

        return $grouped;
    }

    public function updateUserWatchStatus(
        int $userId,
        int $scheduleId,
        string $status,
        int $progress = 0,
        ?int $score = null,
        ?string $notes = null,
        string $tenantId = 'default'
    ): array {
        $allowedStatuses = ['watching', 'completed', 'plan_to_watch', 'dropped', 'on_hold'];
        if (!in_array($status, $allowedStatuses, true)) {
            throw new \InvalidArgumentException('validation.in');
        }

        $entryId = $this->repository->saveWatchlistEntry(
            $userId,
            $scheduleId,
            $status,
            $progress,
            $score,
            $notes,
            $tenantId
        );

        return [
            'id' => $entryId,
            'user_id' => $userId,
            'schedule_id' => $scheduleId,
            'watch_status' => $status,
            'progress_episode' => $progress,
            'score' => $score,
        ];
    }

    public function getUserWatchlist(int $userId, ?string $status = null, string $tenantId = 'default'): array
    {
        return $this->repository->getUserWatchlist($userId, $status, $tenantId);
    }
}
