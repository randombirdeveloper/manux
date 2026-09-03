<?php

declare(strict_types=1);

namespace App\Modules\Engagement\Infrastructure\Persistence;

use App\Database\Connection;
use App\Modules\Engagement\Domain\Repository\StreakRepositoryInterface;
use PDO;

class DatabaseStreakRepository implements StreakRepositoryInterface
{
    public function __construct(private Connection $connection)
    {
    }

    public function findByUserId(int $userId): ?array
    {
        $pdo = $this->connection->getPdo();
        $stmt = $pdo->prepare('SELECT id, current_streak, longest_streak, last_activity_date FROM user_streaks WHERE user_id = :user_id LIMIT 1');
        $stmt->execute([':user_id' => $userId]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        return is_array($row) ? $row : null;
    }

    public function save(int $userId, int $currentStreak, int $longestStreak, string $lastActivityDate): void
    {
        $pdo = $this->connection->getPdo();
        $existing = $this->findByUserId($userId);
        if ($existing === null) {
            $stmt = $pdo->prepare('INSERT INTO user_streaks (user_id, current_streak, longest_streak, last_activity_date) VALUES (:user_id, :current, :longest, :last_date)');
            $stmt->execute([
                ':user_id' => $userId,
                ':current' => $currentStreak,
                ':longest' => $longestStreak,
                ':last_date' => $lastActivityDate,
            ]);
        } else {
            $stmt = $pdo->prepare('UPDATE user_streaks SET current_streak = :current, longest_streak = :longest, last_activity_date = :last_date WHERE user_id = :user_id');
            $stmt->execute([
                ':user_id' => $userId,
                ':current' => $currentStreak,
                ':longest' => $longestStreak,
                ':last_date' => $lastActivityDate,
            ]);
        }
    }
}
