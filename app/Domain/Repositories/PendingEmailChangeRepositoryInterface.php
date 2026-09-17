<?php

declare(strict_types=1);

namespace App\Domain\Repositories;

use App\Domain\Entities\PendingEmailChange;

interface PendingEmailChangeRepositoryInterface extends RepositoryInterface
{
    public function findActiveByUserId(int $userId): ?PendingEmailChange;

    public function findByTokenHash(string $tokenHash): ?PendingEmailChange;

    public function invalidatePreviousForUser(int $userId): void;

    public function markAsUsed(int $id): bool;
}
