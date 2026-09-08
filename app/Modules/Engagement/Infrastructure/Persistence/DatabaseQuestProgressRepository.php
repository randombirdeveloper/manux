<?php

declare(strict_types=1);

namespace App\Modules\Engagement\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\UserQuestProgress;
use App\Domain\Repositories\QuestProgressRepositoryInterface as LegacyQuestProgressRepositoryInterface;
use App\Modules\Engagement\Domain\Repository\QuestProgressRepositoryInterface;

class DatabaseQuestProgressRepository implements QuestProgressRepositoryInterface, LegacyQuestProgressRepositoryInterface
{
    private EntityStoreInterface $entityStore;

    public function __construct(?EntityStoreInterface $entityStore = null)
    {
        $this->entityStore = $entityStore ?? app(EntityStoreInterface::class);
    }

    public function findProgress(int $userId, int $questId, string $date): ?UserQuestProgress
    {
        $res = $this->entityStore->findOneBy(UserQuestProgress::class, [
            'user_id' => $userId,
            'quest_id' => $questId,
            'date' => $date,
        ]);
        return $res instanceof UserQuestProgress ? $res : null;
    }

    public function findUserProgresses(int $userId, string $date): array
    {
        return $this->entityStore->findBy(UserQuestProgress::class, [
            'user_id' => $userId,
            'date' => $date,
        ]);
    }

    public function save(UserQuestProgress $progress): void
    {
        $this->entityStore->save($progress);
    }
}
