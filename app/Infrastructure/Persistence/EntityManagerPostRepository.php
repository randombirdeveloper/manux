<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Database\EntityManager;
use App\Domain\Entities\Post;
use App\Domain\Repositories\PostRepositoryInterface;

class EntityManagerPostRepository implements PostRepositoryInterface
{
    public function __construct(
        private EntityStoreInterface $em
    ) {}

    public function find(int $id): ?Post
    {
        $result = $this->em->find(Post::class, $id);
        return ($result instanceof Post) ? $result : null;
    }

    public function findAll(): array
    {
        return $this->em->findAll(Post::class);
    }

    public function findBy(array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null): array
    {
        return $this->em->findBy(Post::class, $criteria, $orderBy ?? [], $limit, $offset);
    }

    public function findOneBy(array $criteria): ?Post
    {
        $results = $this->findBy($criteria, null, 1);
        return $results[0] ?? null;
    }

    public function save(object $entity): void
    {
        $this->em->save($entity);
    }

    public function delete(object $entity): void
    {
        $this->em->delete($entity);
    }

    public function findByThread(int $threadId, int $limit = 50, int $offset = 0): array
    {
        return $this->findBy(['thread_id' => $threadId], ['created_at' => 'ASC', 'id' => 'ASC'], $limit, $offset);
    }

    public function findByUser(int $userId, int $limit = 20): array
    {
        return $this->findBy(['user_id' => $userId], ['created_at' => 'DESC'], $limit);
    }

    public function count(array $criteria = []): int
    {
        return $this->em->count(Post::class, $criteria);
    }

    public function getReplyCountsForThreads(array $threadIds): array
    {
        $cleanIds = array_values(array_filter(array_map('intval', $threadIds), static fn(int $id): bool => $id > 0));
        if (empty($cleanIds)) {
            return [];
        }

        if ($this->em instanceof EntityManager) {
            $pdo = $this->em->getConnection()->getPdo();
            $placeholders = implode(',', array_fill(0, count($cleanIds), '?'));
            $sql = "SELECT thread_id, COUNT(*) AS total_posts FROM posts WHERE thread_id IN ({$placeholders}) AND (deleted_at IS NULL OR deleted_at = '' OR deleted_at = '0') GROUP BY thread_id";
            $stmt = $pdo->prepare($sql);
            if ($stmt !== false) {
                $stmt->execute($cleanIds);
                $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
                $result = [];
                foreach ($rows as $row) {
                    $tid = (int)($row['thread_id'] ?? 0);
                    $total = (int)($row['total_posts'] ?? 0);
                    $result[$tid] = max(0, $total - 1);
                }
                return $result;
            }
        }

        $result = [];
        foreach ($cleanIds as $tid) {
            $result[$tid] = max(0, $this->count(['thread_id' => $tid]) - 1);
        }
        return $result;
    }

    public function getLastPostsForThreads(array $threadIds): array
    {
        $cleanIds = array_values(array_filter(array_map('intval', $threadIds), static fn(int $id): bool => $id > 0));
        if (empty($cleanIds)) {
            return [];
        }

        if ($this->em instanceof EntityManager) {
            $pdo = $this->em->getConnection()->getPdo();
            $placeholders = implode(',', array_fill(0, count($cleanIds), '?'));
            $sql = "SELECT p.thread_id, p.user_id, p.created_at, u.username
                    FROM posts p
                    LEFT JOIN users u ON u.id = p.user_id
                    INNER JOIN (
                        SELECT thread_id, MAX(id) AS max_post_id
                        FROM posts
                        WHERE thread_id IN ({$placeholders}) AND (deleted_at IS NULL OR deleted_at = '' OR deleted_at = '0')
                        GROUP BY thread_id
                    ) latest ON p.id = latest.max_post_id";
            $stmt = $pdo->prepare($sql);
            if ($stmt !== false) {
                $stmt->execute($cleanIds);
                $rows = $stmt->fetchAll(\PDO::FETCH_ASSOC) ?: [];
                $result = [];
                foreach ($rows as $row) {
                    $tid = (int)($row['thread_id'] ?? 0);
                    $result[$tid] = [
                        'user_id' => (int)($row['user_id'] ?? 0),
                        'username' => (string)($row['username'] ?? ''),
                        'created_at' => (string)($row['created_at'] ?? ''),
                    ];
                }
                return $result;
            }
        }

        return [];
    }
}

