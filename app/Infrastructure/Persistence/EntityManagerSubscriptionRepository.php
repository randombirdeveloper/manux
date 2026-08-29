<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\ThreadSubscription;
use App\Domain\Repositories\SubscriptionRepositoryInterface;

class EntityManagerSubscriptionRepository implements SubscriptionRepositoryInterface
{
    public function __construct(
        private EntityStoreInterface $em
    ) {}

    public function find(int $id): ?object
    {
        return null;
    }

    public function findAll(): array
    {
        return $this->em->findAll(ThreadSubscription::class);
    }

    public function findBy(array $criteria, ?array $orderBy = null, ?int $limit = null, ?int $offset = null): array
    {
        return $this->em->findBy(ThreadSubscription::class, $criteria, $orderBy ?? [], $limit, $offset);
    }

    public function findOneBy(array $criteria): ?ThreadSubscription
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

    public function findByUser(int $userId, int $limit = 20, int $offset = 0): array
    {
        return $this->findBy(['user_id' => $userId], ['created_at' => 'DESC'], $limit, $offset);
    }

    public function existsForUser(int $userId, int $threadId): bool
    {
        return $this->findOneBy(['user_id' => $userId, 'thread_id' => $threadId]) !== null;
    }

    public function subscribersOfThread(int $threadId): array
    {
        $subs = $this->findBy(['thread_id' => $threadId]);
        return array_map(static fn(ThreadSubscription $s): int => $s->user_id, $subs);
    }
}
