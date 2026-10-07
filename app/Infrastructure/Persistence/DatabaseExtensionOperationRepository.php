<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Contracts\Extension\ExtensionOperationRepositoryInterface;
use App\Domain\Extension\ValueObjects\ExtensionOperationPlan;
use App\Domain\Extension\ValueObjects\ExtensionOperationResult;
use PDO;

final class DatabaseExtensionOperationRepository implements ExtensionOperationRepositoryInterface
{
    public function __construct(private readonly PDO $pdo)
    {
    }

    public function createOperation(ExtensionOperationPlan $plan): int
    {
        $now = gmdate('Y-m-d H:i:s');
        $stmt = $this->pdo->prepare('
            INSERT INTO extension_operations (
                operation_uuid, extension_id, operation_type, status,
                from_version, to_version, actor_id, idempotency_key,
                plan_summary, created_at
            ) VALUES (
                :uuid, :ext_id, :type, "running",
                :from_ver, :to_ver, :actor_id, :idempotency,
                :plan, :created_at
            )
        ');
        $stmt->execute([
            'uuid' => $plan->operationUuid,
            'ext_id' => $plan->extensionId,
            'type' => $plan->operationType,
            'from_ver' => $plan->fromVersion,
            'to_ver' => $plan->toVersion,
            'actor_id' => $plan->actorId,
            'idempotency' => $plan->idempotencyKey,
            'plan' => json_encode($plan->toArray()),
            'created_at' => $now,
        ]);

        return (int)$this->pdo->lastInsertId();
    }

    public function recordStep(int $operationId, string $stepName, string $status, int $durationMs = 0, ?string $errorMessage = null, ?array $output = null): void
    {
        $now = gmdate('Y-m-d H:i:s');
        $stmt = $this->pdo->prepare('
            INSERT INTO extension_operation_steps (
                operation_id, step_name, status, duration_ms, error_message, step_output, created_at
            ) VALUES (
                :op_id, :name, :status, :duration, :error, :output, :created_at
            )
        ');
        $stmt->execute([
            'op_id' => $operationId,
            'name' => $stepName,
            'status' => $status,
            'duration' => $durationMs,
            'error' => $errorMessage,
            'output' => $output !== null ? json_encode($output) : null,
            'created_at' => $now,
        ]);
    }

    public function completeOperation(int $operationId, ExtensionOperationResult $result): void
    {
        $now = gmdate('Y-m-d H:i:s');
        $stmt = $this->pdo->prepare('
            UPDATE extension_operations
            SET status = :status, error_key = :error_key, completed_at = :now
            WHERE id = :id
        ');
        $stmt->execute([
            'status' => $result->status,
            'error_key' => $result->errorKey,
            'now' => $now,
            'id' => $operationId,
        ]);

        if ($result->success) {
            $planStmt = $this->pdo->prepare('SELECT * FROM extension_operations WHERE id = :id LIMIT 1');
            $planStmt->execute(['id' => $operationId]);
            $op = $planStmt->fetch();

            if (is_array($op)) {
                $extId = (string)$op['extension_id'];
                $toVersion = (string)$op['to_version'];

                $insStmt = $this->pdo->prepare('
                    INSERT INTO extension_installations (
                        extension_id, installed_version, source, trust_verdict, installed_at, updated_at
                    ) VALUES (
                        :ext_id, :ver, "marketplace", "verified", :now, :now
                    )
                    ON CONFLICT(extension_id) DO UPDATE SET
                        installed_version = :ver,
                        updated_at = :now
                ');
                $insStmt->execute([
                    'ext_id' => $extId,
                    'ver' => $toVersion,
                    'now' => $now,
                ]);
            }
        }
    }

    public function getOperation(int $operationId): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM extension_operations WHERE id = :id LIMIT 1');
        $stmt->execute(['id' => $operationId]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    public function getOperationByUuid(string $uuid): ?array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM extension_operations WHERE operation_uuid = :uuid LIMIT 1');
        $stmt->execute(['uuid' => $uuid]);
        $row = $stmt->fetch();
        return is_array($row) ? $row : null;
    }

    public function listOperations(int $limit = 20, int $offset = 0): array
    {
        $stmt = $this->pdo->prepare('
            SELECT o.*, (SELECT COUNT(*) FROM extension_operation_steps s WHERE s.operation_id = o.id) as step_count
            FROM extension_operations o
            ORDER BY o.id DESC
            LIMIT :limit OFFSET :offset
        ');
        $stmt->bindValue(':limit', $limit, PDO::PARAM_INT);
        $stmt->bindValue(':offset', $offset, PDO::PARAM_INT);
        $stmt->execute();
        return $stmt->fetchAll();
    }

    public function findUnfinishedOperations(): array
    {
        $stmt = $this->pdo->prepare('SELECT * FROM extension_operations WHERE status = "running"');
        $stmt->execute();
        return $stmt->fetchAll();
    }
}
