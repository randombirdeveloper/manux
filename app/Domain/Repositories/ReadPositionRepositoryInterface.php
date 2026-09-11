<?php

declare(strict_types=1);

namespace App\Domain\Repositories;

interface ReadPositionRepositoryInterface extends RepositoryInterface
{
    public function getReadPosition(int $userId, int $threadId, string $tenantId = 'default'): ?int;

    public function setReadPosition(int $userId, int $threadId, int $postId, string $tenantId = 'default'): void;
}
