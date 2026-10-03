<?php

declare(strict_types=1);

namespace App\Privacy;

use App\Database\Connection;
use App\Database\MemoryPdo;
use App\Tenancy\TenantContext;
use App\Tenancy\TenantScopedQueryBuilder;
use PDO;

final class DataDeletionService
{
    private AnonymizationService $anonymizer;

    public function __construct(
        private readonly Connection|PDO|MemoryPdo|null $connection = null,
        ?AnonymizationService $anonymizer = null
    ) {
        $this->anonymizer = $anonymizer ?? new AnonymizationService();
    }

    public function anonymizeUser(int|string $userId, ?string $tenantId = null): array
    {
        $activeTenant = $tenantId ?? TenantContext::getTenantId();

        $qb = new TenantScopedQueryBuilder($this->connection, $activeTenant);
        $user = $qb->table('users')
            ->where('id', '=', $userId)
            ->first();

        if (!is_array($user)) {
            return [
                'user_id' => $userId,
                'found' => false,
                'anonymized' => false,
                'tenant_id' => $activeTenant,
            ];
        }

        $newUsername = $this->anonymizer->generateAnonymizedUsername($userId);
        $newEmail = $this->anonymizer->generateAnonymizedEmail($userId);

        $updateQb = new TenantScopedQueryBuilder($this->connection, $activeTenant);
        $updateQb->table('users')
            ->where('id', '=', $userId)
            ->update([
                'username' => $newUsername,
                'email' => $newEmail,
                'password_hash' => bin2hex(random_bytes(32)),
                'status' => 'deleted',
                'remember_token' => null,
                'two_factor_secret' => null,
                'two_factor_recovery_codes' => null,
                'bio' => null,
                'avatar' => null,
                'ip_address' => $this->anonymizer->maskIp((string)($user['ip_address'] ?? '')),
            ]);

        $sessionsQb = new TenantScopedQueryBuilder($this->connection, $activeTenant);
        $sessionsPurged = $sessionsQb->table('sessions')
            ->where('user_id', '=', $userId)
            ->delete();

        return [
            'user_id' => $userId,
            'found' => true,
            'anonymized' => true,
            'new_username' => $newUsername,
            'sessions_purged' => $sessionsPurged,
            'tenant_id' => $activeTenant,
        ];
    }

    public function hardDeleteUser(int|string $userId, ?string $tenantId = null): array
    {
        $activeTenant = $tenantId ?? TenantContext::getTenantId();

        $tables = ['sessions', 'notifications', 'bookmarks', 'users'];
        $purgedCounts = [];

        foreach ($tables as $table) {
            $qb = new TenantScopedQueryBuilder($this->connection, $activeTenant);
            $key = $table === 'users' ? 'id' : 'user_id';
            $purgedCounts[$table] = $qb->table($table)
                ->where($key, '=', $userId)
                ->delete();
        }

        return [
            'user_id' => $userId,
            'deleted' => true,
            'details' => $purgedCounts,
            'tenant_id' => $activeTenant,
        ];
    }
}
