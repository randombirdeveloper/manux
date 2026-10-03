<?php

declare(strict_types=1);

namespace App\Modules\Forum\Domain\Repository;

use App\Domain\Entities\Poll;

interface PollRepositoryInterface
{
    public function find(int $id): ?Poll;

    public function findAll(): array;

    public function findByThreadId(int $threadId): ?Poll;

    public function findByThreadIdAndTenant(int $threadId, ?int $tenantId): ?Poll;

    public function findWithTenant(int $id, ?int $tenantId): ?Poll;

    public function save(Poll $poll): void;

    public function delete(Poll $poll): void;
}
