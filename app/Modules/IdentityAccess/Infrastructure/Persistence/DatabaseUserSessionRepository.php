<?php

declare(strict_types=1);

namespace App\Modules\IdentityAccess\Infrastructure\Persistence;

use App\Database\Connection;
use App\Modules\IdentityAccess\Domain\Repository\UserSessionRepositoryInterface;
use PDO;

class DatabaseUserSessionRepository implements UserSessionRepositoryInterface
{
    public function __construct(private Connection $connection)
    {
    }

    public function findByUser(int $userId): array
    {
        return $this->getActiveSessions($userId);
    }

    public function getActiveSessions(int $userId): array
    {
        $pdo = $this->connection->getPdo();
        $stmt = $pdo->prepare('SELECT id, session_hash, ip_address, user_agent, device_name, location_city, last_seen_at FROM user_security_sessions WHERE user_id = :user_id AND revoked_at IS NULL ORDER BY last_seen_at DESC');
        $stmt->execute([':user_id' => $userId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function revoke(int $sessionId, int $userId): bool
    {
        return $this->revokeSession($userId, $sessionId, date('Y-m-d H:i:s'));
    }

    public function revokeSession(int $userId, int $sessionId, string $revokedAt): bool
    {
        $pdo = $this->connection->getPdo();
        $stmt = $pdo->prepare('UPDATE user_security_sessions SET revoked_at = :now WHERE id = :id AND user_id = :user_id AND revoked_at IS NULL');
        $stmt->execute([
            ':now' => $revokedAt,
            ':id' => $sessionId,
            ':user_id' => $userId,
        ]);
        return $stmt->rowCount() > 0;
    }

    public function revokeOtherSessions(int $userId, string $currentSessionHash, string $revokedAt): int
    {
        $pdo = $this->connection->getPdo();
        $stmt = $pdo->prepare('UPDATE user_security_sessions SET revoked_at = :now WHERE user_id = :user_id AND session_hash != :hash AND revoked_at IS NULL');
        $stmt->execute([
            ':now' => $revokedAt,
            ':user_id' => $userId,
            ':hash' => $currentSessionHash,
        ]);
        return $stmt->rowCount();
    }

    public function revokeAllOthers(int $userId, int $currentSessionId): void
    {
        $pdo = $this->connection->getPdo();
        $stmt = $pdo->prepare('UPDATE user_security_sessions SET revoked_at = :now WHERE user_id = :user_id AND id != :id AND revoked_at IS NULL');
        $stmt->execute([
            ':now' => date('Y-m-d H:i:s'),
            ':user_id' => $userId,
            ':id' => $currentSessionId,
        ]);
    }

    public function isSessionRevoked(string $sessionHash): bool
    {
        $pdo = $this->connection->getPdo();
        $stmt = $pdo->prepare('SELECT revoked_at FROM user_security_sessions WHERE session_hash = :hash LIMIT 1');
        $stmt->execute([':hash' => $sessionHash]);
        $revokedAt = $stmt->fetchColumn();
        return !empty($revokedAt);
    }
}
