<?php

declare(strict_types=1);

namespace App\Plugins\ReputationStorePlugin\Repositories;

use App\Application\Contracts\EntityStoreInterface;
use App\Database\Connection;
use App\Domain\Entities\User;
use App\Plugins\ReputationStorePlugin\Entities\DailyQuest;
use App\Plugins\ReputationStorePlugin\Entities\ReputationPurchase;
use App\Plugins\ReputationStorePlugin\Entities\ReputationShopItem;
use App\Plugins\ReputationStorePlugin\Entities\UserQuestProgress;
use App\Plugins\ReputationStorePlugin\Entities\UserStreak;
use DateTimeImmutable;

final class DatabaseReputationStoreRepository implements ReputationStoreRepositoryInterface
{
    private EntityStoreInterface $em;

    public function __construct(
        private readonly Connection|EntityStoreInterface $connection,
        ?EntityStoreInterface $em = null
    ) {
        $this->em = $connection instanceof EntityStoreInterface
            ? $connection
            : ($em ?? app(EntityStoreInterface::class));
    }

    public function transactional(callable $callback): mixed
    {
        return $this->em->transactional($callback);
    }

    public function activeQuests(): array
    {
        return $this->em->findBy(DailyQuest::class, ['is_active' => 1], ['id' => 'ASC']);
    }

    public function activeItems(): array
    {
        return $this->em->findBy(ReputationShopItem::class, ['is_active' => 1], ['cost' => 'ASC', 'id' => 'ASC']);
    }

    public function findQuest(int $id): ?DailyQuest
    {
        $quest = $this->em->find(DailyQuest::class, $id);
        return $quest instanceof DailyQuest ? $quest : null;
    }

    public function findItem(int $id): ?ReputationShopItem
    {
        $item = $this->em->find(ReputationShopItem::class, $id);
        return $item instanceof ReputationShopItem ? $item : null;
    }

    public function saveQuest(DailyQuest $quest): void
    {
        $this->em->save($quest);
    }

    public function saveItem(ReputationShopItem $item): void
    {
        $this->em->save($item);
    }

    public function toggleQuest(int $id): bool
    {
        $quest = $this->findQuest($id);
        if ($quest === null) {
            return false;
        }
        $quest->is_active = !$quest->is_active;
        $this->em->save($quest);
        return true;
    }

    public function toggleItem(int $id): bool
    {
        $item = $this->findItem($id);
        if ($item === null) {
            return false;
        }
        $item->is_active = !$item->is_active;
        $this->em->save($item);
        return true;
    }

    public function progress(int $userId, DailyQuest $quest, int $amount, string $date): UserQuestProgress
    {
        $progress = $this->em->findOneBy(UserQuestProgress::class, [
            'user_id' => $userId,
            'quest_id' => (int)$quest->id,
            'date' => $date,
        ]);

        if (!($progress instanceof UserQuestProgress)) {
            $progress = new UserQuestProgress();
            $progress->user_id = $userId;
            $progress->quest_id = (int)$quest->id;
            $progress->date = $date;
        }

        if ($progress->completed_at === null) {
            $criteria = json_decode($quest->criteria_json, true);
            $target = max(1, (int)(is_array($criteria) ? ($criteria['target'] ?? 1) : 1));
            $progress->progress = min($target, $progress->progress + max(0, $amount));
            if ($progress->progress >= $target) {
                $progress->completed_at = date('Y-m-d H:i:s');
            }
        }

        $this->em->save($progress);
        return $progress;
    }

    public function claimReward(UserQuestProgress $progress): bool
    {
        if ($progress->id === null || $progress->completed_at === null || $progress->rewarded_at !== null) {
            return false;
        }

        $rewardedAt = date('Y-m-d H:i:s');
        $updated = $this->em->updateWhere(
            UserQuestProgress::class,
            ['rewarded_at' => $rewardedAt],
            ['id' => $progress->id, 'rewarded_at' => null]
        );

        if ($updated !== 1) {
            return false;
        }

        $progress->rewarded_at = $rewardedAt;
        return true;
    }

    public function savePurchase(ReputationPurchase $purchase): void
    {
        $this->em->save($purchase);
    }

    public function purchases(int $userId): array
    {
        $now = date('Y-m-d H:i:s');
        return $this->em->findBy(
            ReputationPurchase::class,
            [
                'user_id' => $userId,
                '$or' => [
                    ['expires_at' => null],
                    ['expires_at' => ['>=' => $now]],
                ],
            ],
            ['purchased_at' => 'DESC']
        );
    }

    public function updateStreak(int $userId, string $date): UserStreak
    {
        $streak = $this->em->findOneBy(UserStreak::class, ['user_id' => $userId]);
        if (!($streak instanceof UserStreak)) {
            $streak = new UserStreak();
            $streak->user_id = $userId;
        }

        $previousDate = $streak->last_activity_date;
        if ($previousDate !== $date) {
            $yesterday = (new DateTimeImmutable($date))->modify('-1 day')->format('Y-m-d');
            $streak->current_streak = $previousDate === $yesterday ? $streak->current_streak + 1 : 1;
            $streak->longest_streak = max($streak->longest_streak, $streak->current_streak);
            $streak->last_activity_date = $date;
        }

        $this->em->save($streak);
        return $streak;
    }

    public function deductReputation(int $userId, int $cost): bool
    {
        $user = $this->em->find(User::class, $userId);
        if (!($user instanceof User) || $user->reputation < $cost) {
            return false;
        }

        $user->reputation -= $cost;
        $user->updated_at = date('Y-m-d H:i:s');
        $this->em->save($user);
        return true;
    }
}
