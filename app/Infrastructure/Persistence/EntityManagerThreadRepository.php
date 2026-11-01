<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\Thread;
use App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface;

class EntityManagerThreadRepository implements ThreadRepositoryInterface
{
    private ?EntityStoreInterface $em;

    public function __construct(
        ?EntityStoreInterface $em = null
    ) {
        $this->em = $em ?? (function_exists('app') && app()->has(EntityStoreInterface::class) ? app(EntityStoreInterface::class) : null);
    }

    public function getEntityStore(): ?EntityStoreInterface
    {
        return $this->em;
    }

    public function find(int $id): ?Thread
    {
        $result = $this->em?->find(Thread::class, $id);
        return ($result instanceof Thread) ? $result : null;
    }

    public function findAll(): array
    {
        return $this->em !== null ? $this->em->findAll(Thread::class) : [];
    }

    public function findBy(array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null): array
    {
        return $this->em !== null ? $this->em->findBy(Thread::class, $criteria, $orderBy ?? [], $limit, $offset) : [];
    }

    public function findOneBy(array $criteria): ?Thread
    {
        $results = $this->findBy($criteria, null, 1);
        return $results[0] ?? null;
    }

    public function save(object $entity): void
    {
        $this->em?->save($entity);
    }

    public function delete(object $entity): void
    {
        $this->em?->delete($entity);
    }

    public function findBySlug(string $slug): ?Thread
    {
        return $this->findOneBy(['slug' => $slug]);
    }

    public function findByCategory(int $categoryId, int $limit = 20, int $offset = 0): array
    {
        return $this->findBy(['category_id' => $categoryId], ['created_at' => 'DESC'], $limit, $offset);
    }

    public function findLatest(int $limit = 10): array
    {
        return $this->findBy([], ['created_at' => 'DESC'], $limit);
    }

    public function findByUser(int $userId, int $limit = 20): array
    {
        return $this->findBy(['user_id' => $userId], ['created_at' => 'DESC'], $limit);
    }

    public function incrementViews(int $threadId): void
    {
        if ($this->em !== null) {
            $this->em->increment(Thread::class, 'views', 1, ['id' => $threadId]);
            return;
        }

        $thread = $this->find($threadId);
        if ($thread) {
            $thread->views++;
            $this->save($thread);
        }
    }

    public function count(array $criteria = []): int
    {
        return $this->em !== null ? $this->em->count(Thread::class, $criteria) : 0;
    }
}
