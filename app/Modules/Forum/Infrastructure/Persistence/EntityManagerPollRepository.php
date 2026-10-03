<?php

declare(strict_types=1);

namespace App\Modules\Forum\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\Poll;
use App\Modules\Forum\Domain\Repository\PollRepositoryInterface;

class EntityManagerPollRepository implements PollRepositoryInterface
{
    public function __construct(private ?EntityStoreInterface $em = null)
    {
        if ($this->em === null && function_exists('app') && app()->has(EntityStoreInterface::class)) {
            $this->em = app(EntityStoreInterface::class);
        }
    }

    public function find(int $id): ?Poll
    {
        $poll = $this->em?->find(Poll::class, $id);
        return $poll instanceof Poll ? $poll : null;
    }

    public function findAll(): array
    {
        return $this->em !== null ? $this->em->findBy(Poll::class, [], ['id' => 'DESC']) : [];
    }

    public function findByThreadId(int $threadId): ?Poll
    {
        $poll = $this->em?->findOneBy(Poll::class, ['thread_id' => $threadId]);
        return $poll instanceof Poll ? $poll : null;
    }

    public function findByThreadIdAndTenant(int $threadId, ?int $tenantId): ?Poll
    {
        $criteria = ['thread_id' => $threadId];
        if ($tenantId !== null) {
            $criteria['tenant_id'] = $tenantId;
        }
        $poll = $this->em?->findOneBy(Poll::class, $criteria);
        return $poll instanceof Poll ? $poll : null;
    }

    public function findWithTenant(int $id, ?int $tenantId): ?Poll
    {
        $criteria = ['id' => $id];
        if ($tenantId !== null) {
            $criteria['tenant_id'] = $tenantId;
        }
        $poll = $this->em?->findOneBy(Poll::class, $criteria);
        return $poll instanceof Poll ? $poll : null;
    }

    public function save(Poll $poll): void
    {
        $this->em?->save($poll);
    }

    public function delete(Poll $poll): void
    {
        $this->em?->delete($poll);
    }
}
