<?php

declare(strict_types=1);

namespace App\Modules\Engagement\Infrastructure\Persistence;

use App\Database\Connection;
use App\Modules\Engagement\Domain\Repository\QuestRepositoryInterface;
use PDO;

class DatabaseQuestRepository implements QuestRepositoryInterface
{
    public function __construct(private Connection $connection)
    {
    }

    public function recordProgress(int $userId, string $actionType, int $amount = 1, string $today = '', string $now = ''): void
    {
        $pdo = $this->connection->getPdo();
        $today = $today !== '' ? $today : date('Y-m-d');
        $now = $now !== '' ? $now : date('Y-m-d H:i:s');

        $quests = $pdo->query('SELECT id, criteria_json FROM daily_quests WHERE is_active = 1')->fetchAll(PDO::FETCH_ASSOC);

        foreach ($quests as $quest) {
            $criteria = json_decode((string)$quest['criteria_json'], true);
            if (!is_array($criteria) || ($criteria['action'] ?? '') !== $actionType) {
                continue;
            }

            $questId = (int)$quest['id'];
            $targetCount = (int)($criteria['count'] ?? 1);

            $stmt = $pdo->prepare('SELECT id, progress, completed_at FROM user_quest_progress WHERE user_id = :user_id AND quest_id = :quest_id AND date = :today LIMIT 1');
            $stmt->execute([':user_id' => $userId, ':quest_id' => $questId, ':today' => $today]);
            $prog = $stmt->fetch(PDO::FETCH_ASSOC);

            if (!is_array($prog)) {
                $newProgress = min($targetCount, $amount);
                $completedAt = ($newProgress >= $targetCount) ? $now : null;
                $insert = $pdo->prepare('INSERT INTO user_quest_progress (user_id, quest_id, date, progress, completed_at, rewarded_at) VALUES (:u, :q, :d, :p, :c, NULL)');
                $insert->execute([
                    ':u' => $userId,
                    ':q' => $questId,
                    ':d' => $today,
                    ':p' => $newProgress,
                    ':c' => $completedAt,
                ]);
            } else {
                if (empty($prog['completed_at'])) {
                    $newProgress = min($targetCount, (int)$prog['progress'] + $amount);
                    $completedAt = ($newProgress >= $targetCount) ? $now : null;
                    $update = $pdo->prepare('UPDATE user_quest_progress SET progress = :p, completed_at = :c WHERE id = :id');
                    $update->execute([':p' => $newProgress, ':c' => $completedAt, ':id' => (int)$prog['id']]);
                }
            }
        }
    }

    public function claimReward(int $userId, int $questId, string $today = '', string $now = ''): int
    {
        $pdo = $this->connection->getPdo();
        $today = $today !== '' ? $today : date('Y-m-d');
        $now = $now !== '' ? $now : date('Y-m-d H:i:s');

        $stmt = $pdo->prepare('SELECT uqp.id, uqp.completed_at, uqp.rewarded_at, dq.reward_points FROM user_quest_progress uqp JOIN daily_quests dq ON uqp.quest_id = dq.id WHERE uqp.user_id = :user_id AND uqp.quest_id = :quest_id AND uqp.date = :today LIMIT 1');
        $stmt->execute([':user_id' => $userId, ':quest_id' => $questId, ':today' => $today]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        if (!is_array($row) || empty($row['completed_at']) || !empty($row['rewarded_at'])) {
            return 0;
        }

        $reward = (int)$row['reward_points'];

        $update = $pdo->prepare('UPDATE user_quest_progress SET rewarded_at = :now WHERE id = :id');
        $update->execute([':now' => $now, ':id' => (int)$row['id']]);

        $award = $pdo->prepare('UPDATE users SET reputation = reputation + :reward WHERE id = :user_id');
        $award->execute([':reward' => $reward, ':user_id' => $userId]);

        return $reward;
    }

    public function getUserQuests(int $userId, string $today = ''): array
    {
        $pdo = $this->connection->getPdo();
        $today = $today !== '' ? $today : date('Y-m-d');

        $stmt = $pdo->prepare('SELECT dq.id, dq.name, dq.description, dq.reward_points, COALESCE(uqp.progress, 0) as progress, CASE WHEN uqp.completed_at IS NOT NULL THEN 1 ELSE 0 END as is_completed, uqp.rewarded_at as claimed_at FROM daily_quests dq LEFT JOIN user_quest_progress uqp ON dq.id = uqp.quest_id AND uqp.user_id = :user_id AND uqp.date = :today WHERE dq.is_active = 1');
        $stmt->execute([':user_id' => $userId, ':today' => $today]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
