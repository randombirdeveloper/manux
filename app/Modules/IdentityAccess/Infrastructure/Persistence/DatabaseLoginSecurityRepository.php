<?php

declare(strict_types=1);

namespace App\Modules\IdentityAccess\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Domain\Entities\AuditLog;
use App\Domain\Entities\SecurityLoginAttempt;
use App\Domain\Entities\UserSecuritySession;
use App\Modules\IdentityAccess\Domain\Repository\LoginSecurityRepositoryInterface;

class DatabaseLoginSecurityRepository implements LoginSecurityRepositoryInterface
{
    private EntityStoreInterface $entityStore;

    public function __construct(EntityStoreInterface|Connection|null $entityStoreOrConnection = null)
    {
        if ($entityStoreOrConnection instanceof EntityStoreInterface) {
            $this->entityStore = $entityStoreOrConnection;
        } elseif ($entityStoreOrConnection instanceof Connection) {
            $this->entityStore = new EntityManager($entityStoreOrConnection);
        } elseif (function_exists('app') && app()->has(EntityStoreInterface::class)) {
            $this->entityStore = app(EntityStoreInterface::class);
        } else {
            $this->entityStore = new EntityManager();
        }
    }

    public function getRecentFailedAttempts(string $emailHash, string $ipAddress, string $since): array
    {
        $records = $this->entityStore->findBy(
            SecurityLoginAttempt::class,
            [
                'email_hash' => $emailHash,
                'ip_address' => $ipAddress,
                'was_successful' => 0,
                'created_at' => ['>=', $since],
            ],
            ['id' => 'DESC']
        );

        return array_map(static fn (SecurityLoginAttempt $a): string => $a->created_at, $records);
    }

    public function recordAttempt(SecurityLoginAttempt $attempt): void
    {
        $this->entityStore->save($attempt);
    }

    public function getSessions(int $userId): array
    {
        $records = $this->entityStore->findBy(
            UserSecuritySession::class,
            ['user_id' => $userId],
            ['last_seen_at' => 'DESC']
        );

        return array_map(static fn (UserSecuritySession $s): array => [
            'session_hash' => $s->session_hash,
            'ip_address' => $s->ip_address,
            'user_agent' => $s->user_agent,
            'country' => $s->country ?? '',
            'city' => $s->city ?? ($s->location_city ?? ''),
            'last_seen_at' => $s->last_seen_at,
            'revoked_at' => $s->revoked_at,
            'created_at' => $s->created_at,
        ], $records);
    }

    public function revokeSession(int $userId, string $sessionHash): bool
    {
        $affected = $this->entityStore->updateWhere(
            UserSecuritySession::class,
            ['revoked_at' => date('Y-m-d H:i:s')],
            ['user_id' => $userId, 'session_hash' => $sessionHash, 'revoked_at' => null]
        );

        return $affected > 0;
    }

    public function currentSessionRevoked(int $userId, string $sessionHash): bool
    {
        $session = $this->entityStore->findOneBy(UserSecuritySession::class, [
            'user_id' => $userId,
            'session_hash' => $sessionHash,
        ]);

        return $session instanceof UserSecuritySession && !empty($session->revoked_at);
    }

    public function upsertSession(int $userId, string $sessionHash, string $ipAddress, string $userAgent, string $country, string $city): void
    {
        $existing = $this->entityStore->findOneBy(UserSecuritySession::class, ['session_hash' => $sessionHash]);
        $now = date('Y-m-d H:i:s');

        if ($existing instanceof UserSecuritySession) {
            $existing->ip_address = $ipAddress;
            $existing->user_agent = mb_substr($userAgent, 0, 255);
            $existing->country = $country;
            $existing->city = $city;
            $existing->last_seen_at = $now;
            $existing->revoked_at = null;
            $this->entityStore->save($existing);
        } else {
            $session = new UserSecuritySession();
            $session->user_id = $userId;
            $session->session_hash = $sessionHash;
            $session->ip_address = $ipAddress;
            $session->user_agent = mb_substr($userAgent, 0, 255);
            $session->country = $country;
            $session->city = $city;
            $session->last_seen_at = $now;
            $session->created_at = $now;
            $session->revoked_at = null;
            $this->entityStore->save($session);
        }
    }

    public function findPreviousSuccessfulAttempt(int $userId): ?SecurityLoginAttempt
    {
        $attempts = $this->entityStore->findBy(
            SecurityLoginAttempt::class,
            ['user_id' => $userId, 'was_successful' => 1],
            ['id' => 'DESC'],
            2
        );

        return count($attempts) >= 2 ? $attempts[1] : null;
    }

    public function recordLoginAnomalyAudit(int $userId, string $previousIp, string $currentIp, string $previousCountry, string $currentCountry): void
    {
        $audit = new AuditLog();
        $audit->user_id = $userId;
        $audit->action = 'security.login_anomaly';
        $audit->entity_type = 'User';
        $audit->entity_id = (string)$userId;
        $audit->changes_json = (string)json_encode([
            'previous_ip' => $previousIp,
            'current_ip' => $currentIp,
            'previous_country' => $previousCountry,
            'current_country' => $currentCountry,
        ], JSON_THROW_ON_ERROR);
        $audit->ip_address = $currentIp;
        $audit->created_at = date('Y-m-d H:i:s');
        $this->entityStore->save($audit);
    }
}
