<?php

declare(strict_types=1);

namespace App\Infrastructure\Services;

use App\Application\Contracts\AuditReaderInterface;
use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\AuditLog;

final class DefaultAuditReader implements AuditReaderInterface
{
    private EntityStoreInterface $entityStore;

    public function __construct(?EntityStoreInterface $entityStore = null)
    {
        $this->entityStore = $entityStore ?? app(EntityStoreInterface::class);
    }

    public function getLatestLogs(int $limit = 50): array
    {
        $logs = $this->entityStore->findBy(AuditLog::class, [], ['id' => 'DESC'], $limit);
        return array_map(static fn (AuditLog $log): array => (array)$log, $logs);
    }
}
