<?php

declare(strict_types=1);

namespace App\Modules\IdentityAccess\Domain\Repository;

interface HoneypotRepositoryInterface
{
    public function logAttempt(string $username, string $password, string $ip, string $userAgent): void;

    public function findLatestAttempts(int $limit = 50): array;
}
