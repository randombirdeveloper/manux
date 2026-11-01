<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\Post;
use App\Domain\Entities\User;
use App\Modules\Forum\Domain\Repository\PostRepositoryInterface;

class EntityManagerPostRepository implements PostRepositoryInterface
{
    public function __construct(
        private EntityStoreInterface $em
    ) {
    }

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
        $cleanIds = array_values(array_filter(array_map('intval', $threadIds), static fn (int $id): bool => $id > 0));
        if (empty($cleanIds)) {
            return [];
        }

        $grouped = $this->em->countGroupedBy(Post::class, 'thread_id', ['thread_id' => $cleanIds]);
        $result = [];
        foreach ($cleanIds as $tid) {
            $total = $grouped[$tid] ?? 0;
            $result[$tid] = max(0, $total - 1);
        }
        return $result;
    }

    public function getLastPostsForThreads(array $threadIds): array
    {
        $cleanIds = array_values(array_filter(array_map('intval', $threadIds), static fn (int $id): bool => $id > 0));
        if (empty($cleanIds)) {
            return [];
        }

        return $this->em->findLatestGroupedWithUser(Post::class, 'thread_id', $cleanIds, 'user_id');
    }

    public function getSolvedThreadIds(array $threadIds = []): array
    {
        $cleanIds = array_values(array_filter(array_map('intval', $threadIds), static fn (int $id): bool => $id > 0));

        $query = $this->em->query('posts')
            ->distinct()
            ->select('thread_id')
            ->where('is_solution', 1)
            ->whereNull('deleted_at');

        if (!empty($cleanIds)) {
            $query->whereIn('thread_id', $cleanIds);
        }

        $rows = $query->pluck('thread_id');
        return array_values(array_unique(array_map('intval', array_filter($rows, static fn ($id): bool => $id !== null && (int)$id > 0))));
    }
}
