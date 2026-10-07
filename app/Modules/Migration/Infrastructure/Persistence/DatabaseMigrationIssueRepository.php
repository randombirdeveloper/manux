<?php

declare(strict_types=1);

namespace App\Modules\Migration\Infrastructure\Persistence;

use App\Application\Contracts\EntityStoreInterface;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Modules\Migration\Domain\Contract\MigrationIssueRepositoryInterface;
use App\Modules\Migration\Domain\Model\MigrationIssue;
use PDO;

class DatabaseMigrationIssueRepository implements MigrationIssueRepositoryInterface
{
    private EntityStoreInterface $entityStore;
    private ?Connection $connection;

    public function __construct(EntityStoreInterface|Connection|null $entityStoreOrConnection = null)
    {
        if ($entityStoreOrConnection instanceof EntityStoreInterface) {
            $this->entityStore = $entityStoreOrConnection;
            $this->connection = null;
        } elseif ($entityStoreOrConnection instanceof Connection) {
            $this->connection = $entityStoreOrConnection;
            $this->entityStore = new EntityManager($entityStoreOrConnection);
        } else {
            $this->connection = new Connection();
            $this->entityStore = new EntityManager($this->connection);
        }
    }

    public function recordIssue(
        string $runUuid,
        string $stepKey,
        string $severity,
        string $issueCode,
        string $message,
        ?string $entityType = null,
        ?string $sourceId = null,
        ?string $rawPayload = null
    ): void {
        $issue = new MigrationIssue();
        $issue->run_uuid = $runUuid;
        $issue->step_key = $stepKey;
        $issue->severity = $severity;
        $issue->issue_code = $issueCode;
        $issue->message = $message;
        $issue->entity_type = $entityType;
        $issue->source_id = $sourceId !== null ? (string)$sourceId : null;
        $issue->raw_payload = $rawPayload;
        $issue->acknowledged = false;
        $this->entityStore->save($issue);
    }

    public function listByRun(string $runUuid, ?string $severity = null): array
    {
        $criteria = ['run_uuid' => $runUuid];
        if ($severity !== null) {
            $criteria['severity'] = $severity;
        }
        $issues = $this->entityStore->findBy(MigrationIssue::class, $criteria, ['id' => 'DESC'], 500);
        return is_array($issues) ? $issues : [];
    }

    public function countCritical(string $runUuid): int
    {
        $pdo = $this->connection?->getPdo();
        if ($pdo instanceof PDO) {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM migration_issues WHERE run_uuid = ? AND severity = 'critical'");
            $stmt->execute([$runUuid]);
            return (int)$stmt->fetchColumn();
        }
        return count($this->listByRun($runUuid, 'critical'));
    }

    public function countWarnings(string $runUuid): int
    {
        $pdo = $this->connection?->getPdo();
        if ($pdo instanceof PDO) {
            $stmt = $pdo->prepare("SELECT COUNT(*) FROM migration_issues WHERE run_uuid = ? AND severity = 'warning'");
            $stmt->execute([$runUuid]);
            return (int)$stmt->fetchColumn();
        }
        return count($this->listByRun($runUuid, 'warning'));
    }

    public function acknowledgeAll(string $runUuid): void
    {
        $pdo = $this->connection?->getPdo();
        if ($pdo instanceof PDO) {
            $stmt = $pdo->prepare("UPDATE migration_issues SET acknowledged = 1 WHERE run_uuid = ?");
            $stmt->execute([$runUuid]);
        }
    }

    public function deleteByRun(string $runUuid): void
    {
        $this->entityStore->deleteWhere(MigrationIssue::class, ['run_uuid' => $runUuid]);
    }
}
