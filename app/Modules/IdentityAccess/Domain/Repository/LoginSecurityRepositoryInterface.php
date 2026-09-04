<?php

declare(strict_types=1);

namespace App\Modules\IdentityAccess\Domain\Repository;

use App\Domain\Entities\SecurityLoginAttempt;

interface LoginSecurityRepositoryInterface
{
    public function getRecentFailedAttempts(string $emailHash, string $ipAddress, string $since): array;

    public function recordAttempt(SecurityLoginAttempt $attempt): void;

    public function getSessions(int $userId): array;

    public function revokeSession(int $userId, string $sessionHash): bool;

    public function currentSessionRevoked(int $userId, string $sessionHash): bool;

    public function upsertSession(int $userId, string $sessionHash, string $ipAddress, string $userAgent, string $country, string $city): void;

    public function findPreviousSuccessfulAttempt(int $userId): ?SecurityLoginAttempt;

    public function recordLoginAnomalyAudit(int $userId, string $previousIp, string $currentIp, string $previousCountry, string $currentCountry): void;
}
