<?php

declare(strict_types=1);

namespace App\Modules\Engagement\Domain\Repository;

interface StreakRepositoryInterface
{
    public function findByUserId(int $userId): ?array;

    public function save(int $userId, int $currentStreak, int $longestStreak, string $lastActivityDate): void;
}
