<?php

declare(strict_types=1);

namespace App\Modules\IdentityAccess\Domain\Repository;

interface UserSessionRepositoryInterface
{
    public function findByUser(int $userId): array;

    public function getActiveSessions(int $userId): array;

    public function revoke(int $sessionId, int $userId): bool;

    public function revokeSession(int $userId, int $sessionId, string $revokedAt): bool;

    public function revokeOtherSessions(int $userId, string $currentSessionHash, string $revokedAt): int;

    public function revokeAllOthers(int $userId, int $currentSessionId): void;

    public function isSessionRevoked(string $sessionHash): bool;
}
