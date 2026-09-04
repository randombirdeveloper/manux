<?php

declare(strict_types=1);

namespace App\Modules\Engagement\Domain\Repository;

use App\Domain\Entities\UserQuestProgress;

interface QuestProgressRepositoryInterface
{
    public function findProgress(int $userId, int $questId, string $date): ?UserQuestProgress;

    public function findUserProgresses(int $userId, string $date): array;

    public function save(UserQuestProgress $progress): void;
}
