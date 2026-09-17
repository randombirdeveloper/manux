<?php

declare(strict_types=1);

namespace App\Modules\IdentityAccess\Domain\Repository;

interface RememberLoginTokenRepositoryInterface
{
    public function createToken(int $userId, string $selector, string $secretHash, int $ttlSeconds, ?string $userAgent, ?string $ipAddress): void;

    public function findBySelector(string $selector): ?array;

    public function updateToken(int $id, string $newSecretHash, int $ttlSeconds): void;

    public function deleteBySelector(string $selector): void;

    public function deleteByUserId(int $userId): void;
}
