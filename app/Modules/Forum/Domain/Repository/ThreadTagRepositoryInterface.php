<?php

declare(strict_types=1);

namespace App\Modules\Forum\Domain\Repository;

interface ThreadTagRepositoryInterface
{
    public function findTagIdsByThread(int $threadId): array;

    public function sync(int $threadId, array $tagIds): void;

    public function attach(int $threadId, int $tagId): void;

    public function detach(int $threadId, int $tagId): void;
}
