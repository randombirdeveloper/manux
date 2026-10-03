<?php

declare(strict_types=1);

namespace App\Privacy;

use App\Database\Connection;
use App\Database\MemoryPdo;
use App\Tenancy\TenantContext;
use App\Tenancy\TenantScopedQueryBuilder;
use PDO;

final class RetentionPolicyRunner
{
    public function __construct(
        private readonly Connection|PDO|MemoryPdo|null $connection = null
    ) {
    }

    public function purgeAuditLogs(int $retentionDays = 365, ?string $tenantId = null): int
    {
        $cutoffDate = gmdate('Y-m-d H:i:s', time() - ($retentionDays * 86400));
        $activeTenant = $tenantId ?? TenantContext::getTenantId();

        $qb = new TenantScopedQueryBuilder($this->connection, $activeTenant);
        return $qb->table('audit_logs')
            ->where('created_at', '<', $cutoffDate)
            ->delete();
    }

    public function purgeTelemetry(int $retentionDays = 30, ?string $tenantId = null): int
    {
        $cutoffDate = gmdate('Y-m-d H:i:s', time() - ($retentionDays * 86400));
        $activeTenant = $tenantId ?? TenantContext::getTenantId();

        $qb = new TenantScopedQueryBuilder($this->connection, $activeTenant);
        return $qb->table('telemetry_metrics')
            ->where('created_at', '<', $cutoffDate)
            ->delete();
    }

    public function purgeExpiredSessions(int $retentionDays = 30, ?string $tenantId = null): int
    {
        $cutoffDate = gmdate('Y-m-d H:i:s', time() - ($retentionDays * 86400));
        $activeTenant = $tenantId ?? TenantContext::getTenantId();

        $qb = new TenantScopedQueryBuilder($this->connection, $activeTenant);
        return $qb->table('sessions')
            ->where('last_activity', '<', $cutoffDate)
            ->delete();
    }

    public function purgeOldNotifications(int $retentionDays = 90, ?string $tenantId = null): int
    {
        $cutoffDate = gmdate('Y-m-d H:i:s', time() - ($retentionDays * 86400));
        $activeTenant = $tenantId ?? TenantContext::getTenantId();

        $qb = new TenantScopedQueryBuilder($this->connection, $activeTenant);
        return $qb->table('notifications')
            ->where('created_at', '<', $cutoffDate)
            ->where('is_read', '=', 1)
            ->delete();
    }

    public function runAll(array $policyDays = [], ?string $tenantId = null): array
    {
        $auditDays = $policyDays['audit_logs'] ?? 365;
        $telemetryDays = $policyDays['telemetry'] ?? 30;
        $sessionsDays = $policyDays['sessions'] ?? 30;
        $notificationsDays = $policyDays['notifications'] ?? 90;

        return [
            'tenant_id' => $tenantId ?? TenantContext::getTenantId(),
            'audit_logs_purged' => $this->purgeAuditLogs($auditDays, $tenantId),
            'telemetry_purged' => $this->purgeTelemetry($telemetryDays, $tenantId),
            'sessions_purged' => $this->purgeExpiredSessions($sessionsDays, $tenantId),
            'notifications_purged' => $this->purgeOldNotifications($notificationsDays, $tenantId),
            'executed_at' => gmdate('Y-m-d\TH:i:s\Z'),
        ];
    }
}
