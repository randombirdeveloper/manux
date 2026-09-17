<?php

declare(strict_types=1);

namespace App\Modules\IdentityAccess\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\UserSecuritySession;
use App\Domain\Repositories\UserSessionRepositoryInterface as LegacyUserSessionRepositoryInterface;
use App\Modules\IdentityAccess\Domain\Repository\UserSessionRepositoryInterface;

class DatabaseUserSessionRepository implements UserSessionRepositoryInterface, LegacyUserSessionRepositoryInterface
{
    private EntityStoreInterface $entityStore;

    public function __construct(EntityStoreInterface|\App\Database\Connection|null $entityStoreOrConnection = null)
    {
        if ($entityStoreOrConnection instanceof EntityStoreInterface) {
            $this->entityStore = $entityStoreOrConnection;
        } elseif ($entityStoreOrConnection instanceof \App\Database\Connection) {
            $this->entityStore = new \App\Database\EntityManager($entityStoreOrConnection);
        } elseif (function_exists('app') && app()->has(EntityStoreInterface::class)) {
            $this->entityStore = app(EntityStoreInterface::class);
        } else {
            $this->entityStore = new \App\Database\EntityManager();
        }
    }

    public function findByUser(int $userId): array
    {
        return $this->getActiveSessions($userId);
    }

    public function getActiveSessions(int $userId): array
    {
        $records = $this->entityStore->findBy(
            UserSecuritySession::class,
            ['user_id' => $userId, 'revoked_at' => null],
            ['last_seen_at' => 'DESC']
        );

        return array_map(static fn (UserSecuritySession $s): array => [
            'id' => (int)$s->id,
            'session_hash' => $s->session_hash,
            'ip_address' => $s->ip_address,
            'user_agent' => $s->user_agent,
            'device_name' => $s->device_name,
            'location_city' => $s->location_city,
            'last_seen_at' => $s->last_seen_at,
        ], $records);
    }

    public function revoke(int $sessionId, int $userId): bool
    {
        return $this->revokeSession($userId, $sessionId, date('Y-m-d H:i:s'));
    }

    public function revokeSession(int $userId, int $sessionId, string $revokedAt): bool
    {
        $affected = $this->entityStore->updateWhere(
            UserSecuritySession::class,
            ['revoked_at' => $revokedAt],
            ['id' => $sessionId, 'user_id' => $userId, 'revoked_at' => null]
        );
        return $affected > 0;
    }

    public function revokeOtherSessions(int $userId, string $currentSessionHash, string $revokedAt): int
    {
        return $this->entityStore->updateWhere(
            UserSecuritySession::class,
            ['revoked_at' => $revokedAt],
            ['user_id' => $userId, 'session_hash' => ['!=', $currentSessionHash], 'revoked_at' => null]
        );
    }

    public function revokeAllOthers(int $userId, int $currentSessionId): void
    {
        $this->entityStore->updateWhere(
            UserSecuritySession::class,
            ['revoked_at' => date('Y-m-d H:i:s')],
            ['user_id' => $userId, 'id' => ['!=', $currentSessionId], 'revoked_at' => null]
        );
    }

    public function isSessionRevoked(string $sessionHash): bool
    {
        $session = $this->entityStore->findOneBy(UserSecuritySession::class, ['session_hash' => $sessionHash]);
        return $session instanceof UserSecuritySession && !empty($session->revoked_at);
    }
}
