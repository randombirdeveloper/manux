<?php

declare(strict_types=1);

namespace App\Modules\Engagement\Application\Service;

use App\Database\Connection;
use App\Modules\Engagement\Domain\Repository\QuestRepositoryInterface;
use App\Modules\Engagement\Infrastructure\Persistence\DatabaseQuestRepository;
use App\Shared\Domain\Clock\ClockInterface;
use App\Shared\Infrastructure\Clock\SystemClock;

class QuestService
{
    private QuestRepositoryInterface $repository;
    private ClockInterface $clock;

    public function __construct(
        QuestRepositoryInterface|Connection $repositoryOrConnection,
        ?ClockInterface $clock = null
    ) {
        $this->repository = ($repositoryOrConnection instanceof Connection)
            ? new DatabaseQuestRepository($repositoryOrConnection)
            : $repositoryOrConnection;
        $this->clock = $clock ?? new SystemClock();
    }

    public function recordProgress(int $userId, string $actionType, int $amount = 1): void
    {
        $today = $this->clock->now()->format('Y-m-d');
        $now = $this->clock->now()->format('Y-m-d H:i:s');
        $this->repository->recordProgress($userId, $actionType, $amount, $today, $now);
    }

    public function claimReward(int $userId, int $questId): int
    {
        $today = $this->clock->now()->format('Y-m-d');
        $now = $this->clock->now()->format('Y-m-d H:i:s');
        return $this->repository->claimReward($userId, $questId, $today, $now);
    }

    public function getUserQuests(int $userId): array
    {
        $today = $this->clock->now()->format('Y-m-d');
        return $this->repository->getUserQuests($userId, $today);
    }
}
