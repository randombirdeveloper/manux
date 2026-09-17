<?php

declare(strict_types=1);

namespace App\Modules\Engagement\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Domain\Entities\DailyQuest;
use App\Domain\Entities\User;
use App\Domain\Entities\UserQuestProgress;
use App\Domain\Repositories\QuestRepositoryInterface as LegacyQuestRepositoryInterface;
use App\Modules\Engagement\Domain\Repository\QuestRepositoryInterface;

class DatabaseQuestRepository implements QuestRepositoryInterface, LegacyQuestRepositoryInterface
{
    private EntityStoreInterface $em;

    public function __construct(
        ?Connection $connection = null,
        ?EntityStoreInterface $em = null
    ) {
        if ($em !== null) {
            $this->em = $em;
        } elseif ($connection !== null) {
            $this->em = new EntityManager($connection);
        } elseif (function_exists('app') && app()->has(EntityStoreInterface::class)) {
            $this->em = app(EntityStoreInterface::class);
        } else {
            $this->em = new EntityManager();
        }
    }

    public function recordProgress(int $userId, string $actionType, int $amount = 1, string $today = '', string $now = ''): void
    {
        $today = $today !== '' ? $today : date('Y-m-d');
        $now = $now !== '' ? $now : date('Y-m-d H:i:s');

        $quests = $this->em->findBy(DailyQuest::class, ['is_active' => 1]);

        foreach ($quests as $quest) {
            $criteria = json_decode((string)$quest->criteria_json, true);
            if (!is_array($criteria) || ($criteria['action'] ?? '') !== $actionType) {
                continue;
            }

            $questId = (int)$quest->id;
            $targetCount = (int)($criteria['count'] ?? 1);

            $prog = $this->em->findOneBy(UserQuestProgress::class, [
                'user_id' => $userId,
                'quest_id' => $questId,
                'date' => $today,
            ]);

            if ($prog === null) {
                $newProgress = min($targetCount, $amount);
                $completedAt = ($newProgress >= $targetCount) ? $now : null;

                $newProg = new UserQuestProgress();
                $newProg->user_id = $userId;
                $newProg->quest_id = $questId;
                $newProg->date = $today;
                $newProg->progress = $newProgress;
                $newProg->completed_at = $completedAt;
                $newProg->rewarded_at = null;

                $this->em->save($newProg);
            } elseif ($prog instanceof UserQuestProgress) {
                if (empty($prog->completed_at)) {
                    $newProgress = min($targetCount, (int)$prog->progress + $amount);
                    $completedAt = ($newProgress >= $targetCount) ? $now : null;

                    $prog->progress = $newProgress;
                    $prog->completed_at = $completedAt;

                    $this->em->save($prog);
                }
            }
        }
    }

    public function claimReward(int $userId, int $questId, string $today = '', string $now = ''): int
    {
        $today = $today !== '' ? $today : date('Y-m-d');
        $now = $now !== '' ? $now : date('Y-m-d H:i:s');

        $prog = $this->em->findOneBy(UserQuestProgress::class, [
            'user_id' => $userId,
            'quest_id' => $questId,
            'date' => $today,
        ]);

        if (!($prog instanceof UserQuestProgress) || empty($prog->completed_at) || !empty($prog->rewarded_at)) {
            return 0;
        }

        $quest = $this->em->find(DailyQuest::class, $questId);
        if (!($quest instanceof DailyQuest)) {
            return 0;
        }

        $reward = (int)$quest->reward_points;

        $prog->rewarded_at = $now;
        $this->em->save($prog);

        $this->em->increment(User::class, 'reputation', $reward, ['id' => $userId]);

        return $reward;
    }

    public function getUserQuests(int $userId, string $today = ''): array
    {
        $today = $today !== '' ? $today : date('Y-m-d');

        $quests = $this->em->findBy(DailyQuest::class, ['is_active' => 1]);

        $progressList = $this->em->findBy(UserQuestProgress::class, [
            'user_id' => $userId,
            'date' => $today,
        ]);

        $progressMap = [];
        foreach ($progressList as $p) {
            $progressMap[(int)$p->quest_id] = $p;
        }

        $results = [];
        foreach ($quests as $dq) {
            $qid = (int)$dq->id;
            $uqp = $progressMap[$qid] ?? null;
            $results[] = [
                'id' => $qid,
                'name' => (string)$dq->name,
                'description' => (string)$dq->description,
                'reward_points' => (int)$dq->reward_points,
                'progress' => (int)($uqp?->progress ?? 0),
                'is_completed' => ($uqp !== null && !empty($uqp->completed_at)) ? 1 : 0,
                'claimed_at' => $uqp?->rewarded_at,
            ];
        }

        return $results;
    }
}
