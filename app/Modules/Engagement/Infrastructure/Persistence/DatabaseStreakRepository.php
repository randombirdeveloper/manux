<?php

declare(strict_types=1);

namespace App\Modules\Engagement\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\UserStreak;
use App\Domain\Repositories\StreakRepositoryInterface as LegacyStreakRepositoryInterface;
use App\Modules\Engagement\Domain\Repository\StreakRepositoryInterface;

class DatabaseStreakRepository implements StreakRepositoryInterface, LegacyStreakRepositoryInterface
{
    private EntityStoreInterface $entityStore;

    public function __construct(EntityStoreInterface|\App\Database\Connection|null $entityStoreOrConnection = null)
    {
        if ($entityStoreOrConnection instanceof EntityStoreInterface) {
            $this->entityStore = $entityStoreOrConnection;
        } elseif ($entityStoreOrConnection instanceof \App\Database\Connection) {
            $this->entityStore = new \App\Database\EntityManager($entityStoreOrConnection);
        } elseif (function_exists('app') && app()->has(EntityStoreInterface::class)) {
            $this->entityStore = app(EntityStoreInterface::class);
        } else {
            $this->entityStore = new \App\Database\EntityManager();
        }
    }

    public function findByUserId(int $userId): ?array
    {
        $streak = $this->entityStore->findOneBy(UserStreak::class, ['user_id' => $userId]);
        if ($streak instanceof UserStreak) {
            return [
                'id' => (int)$streak->id,
                'current_streak' => (int)$streak->current_streak,
                'longest_streak' => (int)$streak->longest_streak,
                'last_activity_date' => (string)$streak->last_activity_date,
            ];
        }

        return null;
    }

    public function save(int $userId, int $currentStreak, int $longestStreak, string $lastActivityDate): void
    {
        $streak = $this->entityStore->findOneBy(UserStreak::class, ['user_id' => $userId]);
        if (!($streak instanceof UserStreak)) {
            $streak = new UserStreak();
            $streak->user_id = $userId;
        }

        $streak->current_streak = $currentStreak;
        $streak->longest_streak = $longestStreak;
        $streak->last_activity_date = $lastActivityDate;
        $this->entityStore->save($streak);
    }
}
