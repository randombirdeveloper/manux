<?php

declare(strict_types=1);

namespace App\Application\Admin\Audit;

use App\Domain\Entities\AuditLog;
use App\Modules\Operations\Domain\Repository\AuditLogRepositoryInterface;

final class AuditQueryService
{
    public function __construct(
        private readonly AuditLogRepositoryInterface $auditLogs
    ) {
    }

    public function getRecentLogs(int $limit = 50): array
    {
        return $this->auditLogs->findBy([], ['id' => 'DESC'], $limit);
    }

    public function getStats(array $logs): array
    {
        $total = count($logs);
        $today = count(array_filter($logs, fn ($l) => $l instanceof AuditLog && str_starts_with((string)$l->created_at, date('Y-m-d'))));
        $uniqueUsers = count(array_unique(array_filter(array_map(fn ($l) => $l instanceof AuditLog ? $l->user_id : null, $logs))));

        return [
            'total' => $total,
            'today' => $today,
            'unique_users' => $uniqueUsers,
        ];
    }

    public function getLog(int $id): ?AuditLog
    {
        $log = $this->auditLogs->find($id);
        return $log instanceof AuditLog ? $log : null;
    }
}
