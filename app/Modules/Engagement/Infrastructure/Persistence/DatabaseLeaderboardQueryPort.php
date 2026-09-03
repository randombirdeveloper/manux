<?php

declare(strict_types=1);

namespace App\Modules\Engagement\Infrastructure\Persistence;

use App\Database\Connection;
use App\Modules\Engagement\Application\Port\LeaderboardQueryPortInterface;
use PDO;

class DatabaseLeaderboardQueryPort implements LeaderboardQueryPortInterface
{
    public function __construct(private Connection $connection)
    {
    }

    public function getLeaderboard(string $period = 'all_time', int $limit = 50): array
    {
        $pdo = $this->connection->getPdo();
        $safeLimit = max(1, min($limit, 100));

        $sql = 'SELECT u.id, u.username, u.reputation, COALESCE(u.leaderboard_opt_out, 0) as leaderboard_opt_out FROM users u ORDER BY u.reputation DESC LIMIT :limit';
        $stmt = $pdo->prepare($sql);
        $stmt->bindValue(':limit', $safeLimit, PDO::PARAM_INT);
        $stmt->execute();
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $results = [];
        $rank = 1;
        foreach ($rows as $row) {
            $optOut = (bool)$row['leaderboard_opt_out'];
            $results[] = [
                'rank' => $rank++,
                'user_id' => $optOut ? 0 : (int)$row['id'],
                'username' => $optOut ? __('gamification.leaderboard.anonymous_user') : (string)$row['username'],
                'reputation' => (int)$row['reputation'],
                'is_anonymous' => $optOut,
            ];
        }

        return $results;
    }
}
