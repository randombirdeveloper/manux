<?php

declare(strict_types=1);

namespace App\Infrastructure\Services;

use App\Application\Contracts\AuditReaderInterface;
use App\Database\EntityManager;

final class DefaultAuditReader implements AuditReaderInterface
{
    private EntityManager $em;

    public function __construct(?EntityManager $em = null)
    {
        $this->em = $em ?? app(EntityManager::class);
    }

    public function getLatestLogs(int $limit = 50): array
    {
        $pdo = $this->em->getConnection()->getPdo();
        $stmt = $pdo->prepare("SELECT * FROM audit_logs ORDER BY id DESC LIMIT :limit");
        $stmt->bindValue(':limit', $limit, \PDO::PARAM_INT);
        $stmt->execute();
        $logs = $stmt->fetchAll(\PDO::FETCH_ASSOC);

        return is_array($logs) ? $logs : [];
    }
}
