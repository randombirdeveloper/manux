<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\Thread;
use App\Domain\Repositories\ThreadRepositoryInterface;

class EntityManagerThreadRepository implements ThreadRepositoryInterface
{
    public function __construct(
        private EntityStoreInterface $em
    ) {}

    public function find(int $id): ?Thread
    {

        $result = $this->em->find(Thread::class, $id);
        return ($result instanceof Thread) ? $result : null;
    }

    public function findAll(): array
    {
        return $this->em->findAll(Thread::class);
    }

    public function findBy(array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null): array
    {
        return $this->em->findBy(Thread::class, $criteria, $orderBy ?? [], $limit, $offset);
    }

    public function findOneBy(array $criteria): ?Thread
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

    public function incrementViews(int $threadId): void
    {
        $thread = $this->find($threadId);
        if ($thread) {
            $thread->views++;
            $this->save($thread);
        }
    }
}

