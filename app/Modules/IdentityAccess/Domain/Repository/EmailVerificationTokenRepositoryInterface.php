<?php

declare(strict_types=1);

namespace App\Modules\IdentityAccess\Domain\Repository;

interface EmailVerificationTokenRepositoryInterface
{
    public function createToken(int $userId, string $tokenHash, int $ttlSeconds = 86400): void;

    public function findByTokenHash(string $tokenHash): ?array;

    public function markAsUsed(int $id): void;

    public function invalidateUnusedForUser(int $userId): void;
}
