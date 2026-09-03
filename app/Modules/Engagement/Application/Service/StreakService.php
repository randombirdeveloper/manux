<?php

declare(strict_types=1);

namespace App\Modules\Engagement\Application\Service;

use App\Database\Connection;
use App\Modules\Engagement\Domain\Repository\StreakRepositoryInterface;
use App\Modules\Engagement\Infrastructure\Persistence\DatabaseStreakRepository;
use App\Shared\Domain\Clock\ClockInterface;
use App\Shared\Infrastructure\Clock\SystemClock;
use DateTimeImmutable;

class StreakService
{
    private StreakRepositoryInterface $repository;
    private ClockInterface $clock;

    public function __construct(
        StreakRepositoryInterface|Connection $repositoryOrConnection,
        ?ClockInterface $clock = null
    ) {
        $this->repository = ($repositoryOrConnection instanceof Connection)
            ? new DatabaseStreakRepository($repositoryOrConnection)
            : $repositoryOrConnection;
        $this->clock = $clock ?? new SystemClock();
    }

    public function recordActivity(int $userId, ?string $todayDate = null, bool $hasFreeze = false): array
    {
        $today = $todayDate ?? $this->clock->now()->format('Y-m-d');
        $row = $this->repository->findByUserId($userId);

        if ($row === null) {
            $this->repository->save($userId, 1, 1, $today);

            return [
                'current_streak' => 1,
                'longest_streak' => 1,
                'freeze_used' => false,
                'milestone_awarded' => null,
            ];
        }

        $lastDate = (string)$row['last_activity_date'];
        $currentStreak = (int)$row['current_streak'];
        $longestStreak = (int)$row['longest_streak'];
        $freezeUsed = false;

        if ($lastDate === $today) {
            return [
                'current_streak' => $currentStreak,
                'longest_streak' => $longestStreak,
                'freeze_used' => false,
                'milestone_awarded' => null,
            ];
        }

        $parsedToday = DateTimeImmutable::createFromFormat('Y-m-d', $today);
        $todayDt = $parsedToday instanceof DateTimeImmutable ? $parsedToday : $this->clock->now();
        $yesterday = $todayDt->modify('-1 day')->format('Y-m-d');

        if ($lastDate === $yesterday) {
            $currentStreak++;
        } else {
            $lastDt = DateTimeImmutable::createFromFormat('Y-m-d', $lastDate);
            $diffDays = $lastDt instanceof DateTimeImmutable ? (int)$todayDt->diff($lastDt)->format('%a') : 999;
            if ($diffDays === 2 && $hasFreeze) {
                $freezeUsed = true;
                $currentStreak++;
            } else {
                $currentStreak = 1;
            }
        }

        if ($currentStreak > $longestStreak) {
            $longestStreak = $currentStreak;
        }

        $milestone = in_array($currentStreak, [7, 30, 100], true) ? $currentStreak : null;

        $this->repository->save($userId, $currentStreak, $longestStreak, $today);

        return [
            'current_streak' => $currentStreak,
            'longest_streak' => $longestStreak,
            'freeze_used' => $freezeUsed,
            'milestone_awarded' => $milestone,
        ];
    }
}
