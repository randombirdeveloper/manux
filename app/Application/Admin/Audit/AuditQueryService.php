<?php

declare(strict_types=1);

namespace App\Application\Admin\Audit;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\AuditLog;

final class AuditQueryService
{
    public function __construct(
        private readonly EntityStoreInterface $entities
    ) {}

    public function getRecentLogs(int $limit = 50): array
    {
        return $this->entities->findBy(AuditLog::class, [], ['id' => 'DESC'], $limit);
    }

    public function getStats(array $logs): array
    {
        $total = count($logs);
        $today = count(array_filter($logs, fn($l) => $l instanceof AuditLog && str_starts_with((string)$l->created_at, date('Y-m-d'))));
        $uniqueUsers = count(array_unique(array_filter(array_map(fn($l) => $l instanceof AuditLog ? $l->user_id : null, $logs))));

        return [
            'total' => $total,
            'today' => $today,
            'unique_users' => $uniqueUsers,
        ];
    }

    public function getLog(int $id): ?AuditLog
    {
        $log = $this->entities->find(AuditLog::class, $id);
        return $log instanceof AuditLog ? $log : null;
    }
}
