<?php

declare(strict_types=1);

namespace App\Domain\Repositories;

use App\Domain\Entities\PersonalAccessTokenEntity;

interface TokenRepositoryInterface extends RepositoryInterface
{
    public function findByTokenHash(string $tokenHash): ?PersonalAccessTokenEntity;

    public function findActiveByUser(int $userId): array;

    public function revokeAllForUser(int $userId): int;
}
