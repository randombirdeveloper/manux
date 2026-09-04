<?php

declare(strict_types=1);

namespace App\Modules\Engagement\Infrastructure\Persistence;

use App\Database\Connection;
use App\Modules\Engagement\Domain\Repository\PostReactionRepositoryInterface;
use App\Shared\Domain\Clock\ClockInterface;
use App\Shared\Infrastructure\Clock\SystemClock;
use PDO;

class DatabasePostReactionRepository implements PostReactionRepositoryInterface
{
    private ClockInterface $clock;

    public function __construct(
        private Connection $connection,
        ?ClockInterface $clock = null
    ) {
        $this->clock = $clock ?? new SystemClock();
    }

    public function addIfAbsent(int $tenantId, int $postId, int $userId, string $reactionType): bool
    {
        $pdo = $this->connection->getPdo();
        $driver = (string)$pdo->getAttribute(PDO::ATTR_DRIVER_NAME);
        $sql = $driver === 'sqlite'
            ? 'INSERT OR IGNORE INTO post_reactions (tenant_id, post_id, user_id, reaction_type, created_at) VALUES (:tenant_id, :post_id, :user_id, :reaction_type, :created_at)'
            : 'INSERT IGNORE INTO post_reactions (tenant_id, post_id, user_id, reaction_type, created_at) VALUES (:tenant_id, :post_id, :user_id, :reaction_type, :created_at)';
        $stmt = $pdo->prepare($sql);
        $stmt->execute([
            ':tenant_id' => $tenantId,
            ':post_id' => $postId,
            ':user_id' => $userId,
            ':reaction_type' => $reactionType,
            ':created_at' => $this->clock->now()->format('Y-m-d H:i:s'),
        ]);

        return $stmt->rowCount() > 0;
    }

    public function removeIfExists(int $tenantId, int $postId, int $userId, string $reactionType): bool
    {
        $pdo = $this->connection->getPdo();
        $stmt = $pdo->prepare('DELETE FROM post_reactions WHERE tenant_id = :tenant_id AND post_id = :post_id AND user_id = :user_id AND reaction_type = :reaction_type');
        $stmt->execute([
            ':tenant_id' => $tenantId,
            ':post_id' => $postId,
            ':user_id' => $userId,
            ':reaction_type' => $reactionType,
        ]);

        return $stmt->rowCount() > 0;
    }

    public function remove(int $tenantId, int $postId, int $userId, string $reactionType): bool
    {
        return $this->removeIfExists($tenantId, $postId, $userId, $reactionType);
    }

    public function summariesForPosts(int $tenantId, array $postIds, ?int $currentUserId = null): array
    {
        if (empty($postIds)) {
            return [];
        }

        $pdo = $this->connection->getPdo();
        $inClause = implode(',', array_map('intval', $postIds));

        $sql = "SELECT post_id, reaction_type, COUNT(*) as count FROM post_reactions WHERE tenant_id = :tenant_id AND post_id IN ({$inClause}) GROUP BY post_id, reaction_type";
        $stmt = $pdo->prepare($sql);
        $stmt->execute([':tenant_id' => $tenantId]);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $userReactions = [];
        if ($currentUserId !== null && $currentUserId > 0) {
            $uSql = "SELECT post_id, reaction_type FROM post_reactions WHERE tenant_id = :tenant_id AND user_id = :user_id AND post_id IN ({$inClause})";
            $uStmt = $pdo->prepare($uSql);
            $uStmt->execute([
                ':tenant_id' => $tenantId,
                ':user_id' => $currentUserId,
            ]);
            foreach ($uStmt->fetchAll(PDO::FETCH_ASSOC) as $ur) {
                $userReactions[(int)$ur['post_id']][(string)$ur['reaction_type']] = true;
            }
        }

        $summaries = [];
        foreach ($postIds as $pid) {
            $summaries[(int)$pid] = [
                'post_id' => (int)$pid,
                'total' => 0,
                'reactions' => [],
            ];
        }

        foreach ($rows as $row) {
            $pId = (int)$row['post_id'];
            $type = (string)$row['reaction_type'];
            $count = (int)$row['count'];
            $summaries[$pId]['total'] += $count;
            $summaries[$pId]['reactions'][] = [
                'type' => $type,
                'count' => $count,
                'reacted_by_me' => isset($userReactions[$pId][$type]),
            ];
        }

        return $summaries;
    }

    public function userReactionsForPost(int $tenantId, int $postId, int $userId): array
    {
        $pdo = $this->connection->getPdo();
        $stmt = $pdo->prepare('SELECT reaction_type FROM post_reactions WHERE tenant_id = :tenant_id AND post_id = :post_id AND user_id = :user_id');
        $stmt->execute([
            ':tenant_id' => $tenantId,
            ':post_id' => $postId,
            ':user_id' => $userId,
        ]);

        return array_column($stmt->fetchAll(PDO::FETCH_ASSOC), 'reaction_type');
    }

    public function reactors(int $tenantId, int $postId, ?string $type = null, int $limit = 50, ?string $lastCreatedAt = null, ?int $lastId = null): array
    {
        $pdo = $this->connection->getPdo();
        $sql = 'SELECT pr.id, pr.user_id, pr.reaction_type, pr.created_at, u.username FROM post_reactions pr JOIN users u ON pr.user_id = u.id WHERE pr.tenant_id = :tenant_id AND pr.post_id = :post_id';
        $params = [':tenant_id' => $tenantId, ':post_id' => $postId];
        if ($type !== null && $type !== '') {
            $sql .= ' AND pr.reaction_type = :type';
            $params[':type'] = $type;
        }
        if ($lastCreatedAt !== null && $lastId !== null) {
            $sql .= ' AND (pr.created_at < :last_created_at OR (pr.created_at = :last_created_at AND pr.id < :last_id))';
            $params[':last_created_at'] = $lastCreatedAt;
            $params[':last_id'] = $lastId;
        }
        $sql .= ' ORDER BY pr.created_at DESC, pr.id DESC LIMIT :limit';
        $stmt = $pdo->prepare($sql);
        foreach ($params as $k => $v) {
            $stmt->bindValue($k, $v);
        }
        $stmt->bindValue(':limit', max(1, min($limit, 100)), PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
