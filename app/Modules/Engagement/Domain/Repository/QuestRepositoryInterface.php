<?php

declare(strict_types=1);

namespace App\Modules\Engagement\Domain\Repository;

interface QuestRepositoryInterface
{
    public function recordProgress(int $userId, string $actionType, int $amount = 1, string $today = '', string $now = ''): void;

    public function claimReward(int $userId, int $questId, string $today = '', string $now = ''): int;

    public function getUserQuests(int $userId, string $today = ''): array;
}
