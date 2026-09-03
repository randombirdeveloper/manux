<?php

declare(strict_types=1);

namespace App\Modules\IdentityAccess\Application\Service;

use App\Database\Connection;
use App\Modules\IdentityAccess\Domain\Repository\UserSessionRepositoryInterface;
use App\Modules\IdentityAccess\Infrastructure\Persistence\DatabaseUserSessionRepository;
use App\Shared\Domain\Clock\ClockInterface;
use App\Shared\Infrastructure\Clock\SystemClock;

class UserSessionService
{
    private UserSessionRepositoryInterface $repository;
    private ClockInterface $clock;

    public function __construct(
        UserSessionRepositoryInterface|Connection $repositoryOrConnection,
        ?ClockInterface $clock = null
    ) {
        $this->repository = ($repositoryOrConnection instanceof Connection)
            ? new DatabaseUserSessionRepository($repositoryOrConnection)
            : $repositoryOrConnection;
        $this->clock = $clock ?? new SystemClock();
    }

    public function getActiveSessions(int $userId, string $currentSessionHash = ''): array
    {
        $rows = $this->repository->getActiveSessions($userId);

        $sessions = [];
        foreach ($rows as $row) {
            $hash = (string)$row['session_hash'];
            $sessions[] = [
                'id' => (int)$row['id'],
                'ip_address' => (string)$row['ip_address'],
                'user_agent' => (string)$row['user_agent'],
                'device_name' => $row['device_name'] !== null ? (string)$row['device_name'] : $this->detectDevice((string)$row['user_agent']),
                'location_city' => $row['location_city'] !== null ? (string)$row['location_city'] : null,
                'last_seen_at' => (string)$row['last_seen_at'],
                'is_current' => ($currentSessionHash !== '' && hash_equals($currentSessionHash, $hash)),
            ];
        }

        return $sessions;
    }

    public function revokeSession(int $userId, int $sessionId): bool
    {
        $now = $this->clock->now()->format('Y-m-d H:i:s');
        return $this->repository->revokeSession($userId, $sessionId, $now);
    }

    public function revokeOtherSessions(int $userId, string $currentSessionHash): int
    {
        $now = $this->clock->now()->format('Y-m-d H:i:s');
        return $this->repository->revokeOtherSessions($userId, $currentSessionHash, $now);
    }

    public function isSessionRevoked(string $sessionHash): bool
    {
        return $this->repository->isSessionRevoked($sessionHash);
    }

    private function detectDevice(string $userAgent): string
    {
        if (str_contains($userAgent, 'Mobile') || str_contains($userAgent, 'Android') || str_contains($userAgent, 'iPhone')) {
            return 'Mobile';
        }
        if (str_contains($userAgent, 'Tablet') || str_contains($userAgent, 'iPad')) {
            return 'Tablet';
        }
        return 'Desktop';
    }
}
