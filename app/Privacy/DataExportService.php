<?php

declare(strict_types=1);

namespace App\Privacy;

use App\Database\Connection;
use App\Database\MemoryPdo;
use App\Tenancy\TenantContext;
use App\Tenancy\TenantScopedQueryBuilder;
use PDO;

final class DataExportService
{
    private AnonymizationService $anonymizer;

    public function __construct(
        private readonly Connection|PDO|MemoryPdo|null $connection = null,
        ?AnonymizationService $anonymizer = null
    ) {
        $this->anonymizer = $anonymizer ?? new AnonymizationService();
    }

    public function exportUserData(int|string $userId, ?string $tenantId = null): array
    {
        $activeTenant = $tenantId ?? TenantContext::getTenantId();

        $userRecord = $this->fetchUserRecord($userId, $activeTenant);
        $threads = $this->fetchUserThreads($userId, $activeTenant);
        $posts = $this->fetchUserPosts($userId, $activeTenant);
        $activities = $this->fetchUserActivity($userId, $activeTenant);

        $sanitizedUser = $userRecord !== null ? $this->anonymizer->sanitizeUserData($userRecord) : [];

        return [
            'schema_version' => '1.0.0',
            'export_date' => gmdate('Y-m-d\TH:i:s\Z'),
            'tenant_id' => $activeTenant,
            'user_id' => $userId,
            'profile' => $sanitizedUser,
            'threads' => $threads,
            'posts' => $posts,
            'activity_log' => $activities,
        ];
    }

    public function toJson(int|string $userId, ?string $tenantId = null): string
    {
        $data = $this->exportUserData($userId, $tenantId);
        return json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE) ?: '{}';
    }

    private function fetchUserRecord(int|string $userId, string $tenantId): ?array
    {
        $qb = new TenantScopedQueryBuilder($this->connection, $tenantId);
        $row = $qb->table('users')
            ->where('id', '=', $userId)
            ->first();

        return is_array($row) ? $row : null;
    }

    private function fetchUserThreads(int|string $userId, string $tenantId): array
    {
        $qb = new TenantScopedQueryBuilder($this->connection, $tenantId);
        $rows = $qb->table('threads')
            ->where('user_id', '=', $userId)
            ->get();

        return is_array($rows) ? $rows : [];
    }

    private function fetchUserPosts(int|string $userId, string $tenantId): array
    {
        $qb = new TenantScopedQueryBuilder($this->connection, $tenantId);
        $rows = $qb->table('posts')
            ->where('user_id', '=', $userId)
            ->get();

        return is_array($rows) ? $rows : [];
    }

    private function fetchUserActivity(int|string $userId, string $tenantId): array
    {
        $qb = new TenantScopedQueryBuilder($this->connection, $tenantId);
        $rows = $qb->table('audit_logs')
            ->where('user_id', '=', $userId)
            ->get();

        if (!is_array($rows)) {
            return [];
        }

        return array_map(function (array $log): array {
            if (isset($log['ip_address'])) {
                $log['ip_address'] = $this->anonymizer->maskIp((string)$log['ip_address']);
            }
            return $log;
        }, $rows);
    }
}
