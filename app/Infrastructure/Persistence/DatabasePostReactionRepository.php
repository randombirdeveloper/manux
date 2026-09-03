<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Database\Connection;
use App\Domain\Repositories\PostReactionRepositoryInterface;
use PDO;

final class DatabasePostReactionRepository implements PostReactionRepositoryInterface
{
    public function __construct(private Connection $connection)
    {
    }

    public function addIfAbsent(int $tenantId, int $postId, int $userId, string $type): bool
    {
        $pdo = $this->connection->getPdo();
        $check = $pdo->prepare('SELECT id FROM post_reactions WHERE tenant_id = :tid AND post_id = :pid AND user_id = :uid AND reaction_type = :type LIMIT 1');
        $check->execute([
            ':tid' => $tenantId,
            ':pid' => $postId,
            ':uid' => $userId,
            ':type' => $type,
        ]);

        if ($check->fetchColumn() !== false) {
            return false;
        }

        $insert = $pdo->prepare('INSERT INTO post_reactions (tenant_id, post_id, user_id, reaction_type, created_at) VALUES (:tid, :pid, :uid, :type, :created)');
        $insert->execute([
            ':tid' => $tenantId,
            ':pid' => $postId,
            ':uid' => $userId,
            ':type' => $type,
            ':created' => date('Y-m-d H:i:s'),
        ]);

        return true;
    }

    public function remove(int $tenantId, int $postId, int $userId, string $type): bool
    {
        $pdo = $this->connection->getPdo();
        $stmt = $pdo->prepare('DELETE FROM post_reactions WHERE tenant_id = :tid AND post_id = :pid AND user_id = :uid AND reaction_type = :type');
        $stmt->execute([
            ':tid' => $tenantId,
            ':pid' => $postId,
            ':uid' => $userId,
            ':type' => $type,
        ]);

        return $stmt->rowCount() > 0;
    }

    public function summariesForPosts(int $tenantId, array $postIds, ?int $currentUserId = null): array
    {
        if (empty($postIds)) {
            return [];
        }

        $cleanIds = array_values(array_unique(array_filter(array_map('intval', $postIds), fn(int $id): bool => $id > 0)));
        if (empty($cleanIds)) {
            return [];
        }

        $pdo = $this->connection->getPdo();
        $placeholders = implode(',', array_fill(0, count($cleanIds), '?'));

        $stmt = $pdo->prepare("SELECT post_id, reaction_type, COUNT(*) as cnt FROM post_reactions WHERE tenant_id = ? AND post_id IN ({$placeholders}) GROUP BY post_id, reaction_type");
        $params = array_merge([$tenantId], $cleanIds);
        $stmt->execute($params);
        $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

        $userReactions = [];
        if ($currentUserId !== null && $currentUserId > 0) {
            $userStmt = $pdo->prepare("SELECT post_id, reaction_type FROM post_reactions WHERE tenant_id = ? AND user_id = ? AND post_id IN ({$placeholders})");
            $userParams = array_merge([$tenantId, $currentUserId], $cleanIds);
            $userStmt->execute($userParams);
            $userRows = $userStmt->fetchAll(PDO::FETCH_ASSOC);
            foreach ($userRows as $ur) {
                $pId = (int)$ur['post_id'];
                $rType = (string)$ur['reaction_type'];
                $userReactions[$pId][$rType] = true;
            }
        }

        $result = [];
        foreach ($cleanIds as $id) {
            $result[$id] = [
                'post_id' => $id,
                'total' => 0,
                'reactions' => [],
            ];
        }

        foreach ($rows as $row) {
            $pId = (int)$row['post_id'];
            $rType = (string)$row['reaction_type'];
            $cnt = (int)$row['cnt'];
            $reactedByMe = isset($userReactions[$pId][$rType]);

            $result[$pId]['total'] += $cnt;
            $result[$pId]['reactions'][] = [
                'type' => $rType,
                'count' => $cnt,
                'reacted_by_me' => $reactedByMe,
            ];
        }

        return $result;
    }

    public function reactors(int $tenantId, int $postId, string $type, int $limit = 50): array
    {
        $pdo = $this->connection->getPdo();
        $stmt = $pdo->prepare('SELECT u.id, u.username, r.created_at FROM post_reactions r JOIN users u ON r.user_id = u.id WHERE r.tenant_id = :tid AND r.post_id = :pid AND r.reaction_type = :type ORDER BY r.created_at DESC LIMIT :limit');
        $stmt->bindValue(':tid', $tenantId, PDO::PARAM_INT);
        $stmt->bindValue(':pid', $postId, PDO::PARAM_INT);
        $stmt->bindValue(':type', $type, PDO::PARAM_STR);
        $stmt->bindValue(':limit', max(1, min(100, $limit)), PDO::PARAM_INT);
        $stmt->execute();

        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
