<?php

declare(strict_types=1);

namespace App\Domain\Repositories;

interface RecoveryCodeRepositoryInterface
{
    public function storeCodes(int $userId, array $hashedCodes): void;

    public function findUnusedCodes(int $userId): array;

    public function markAsUsed(int $userId, string $codeHash): bool;

    public function deleteAllForUser(int $userId): void;
}
