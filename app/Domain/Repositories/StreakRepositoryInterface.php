<?php

declare(strict_types=1);

namespace App\Domain\Repositories;

interface StreakRepositoryInterface
{
    public function findByUserId(int $userId): ?array;

    public function save(int $userId, int $currentStreak, int $longestStreak, string $lastActivityDate): void;
}
