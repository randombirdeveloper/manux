<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Application\Contracts\Extension\ExtensionOperationRepositoryInterface;
use App\Database\Connection;
use App\Database\Query\Expression;
use App\Database\Query\QueryBuilder;
use App\Domain\Extension\ValueObjects\ExtensionOperationPlan;
use App\Domain\Extension\ValueObjects\ExtensionOperationResult;
use PDO;

final class DatabaseExtensionOperationRepository implements ExtensionOperationRepositoryInterface
{
    private Connection $connection;

    public function __construct(Connection|PDO $connectionOrPdo)
    {
        $this->connection = $connectionOrPdo instanceof Connection
            ? $connectionOrPdo
            : new Connection($connectionOrPdo);
    }

    public function createOperation(ExtensionOperationPlan $plan): int
    {
        $now = gmdate('Y-m-d H:i:s');
        $id = (new QueryBuilder($this->connection))
            ->table('extension_operations')
            ->insertGetId([
                'operation_uuid' => $plan->operationUuid,
                'extension_id' => $plan->extensionId,
                'operation_type' => $plan->operationType,
                'status' => 'running',
                'from_version' => $plan->fromVersion,
                'to_version' => $plan->toVersion,
                'actor_id' => $plan->actorId,
                'idempotency_key' => $plan->idempotencyKey,
                'plan_summary' => json_encode($plan->toArray()),
                'created_at' => $now,
            ]);

        return (int)$id;
    }

    public function recordStep(int $operationId, string $stepName, string $status, int $durationMs = 0, ?string $errorMessage = null, ?array $output = null): void
    {
        $now = gmdate('Y-m-d H:i:s');
        (new QueryBuilder($this->connection))
            ->table('extension_operation_steps')
            ->insert([
                'operation_id' => $operationId,
                'step_name' => $stepName,
                'status' => $status,
                'duration_ms' => $durationMs,
                'error_message' => $errorMessage,
                'step_output' => $output !== null ? json_encode($output) : null,
                'created_at' => $now,
            ]);
    }

    public function completeOperation(int $operationId, ExtensionOperationResult $result): void
    {
        $now = gmdate('Y-m-d H:i:s');
        (new QueryBuilder($this->connection))
            ->table('extension_operations')
            ->where('id', $operationId)
            ->update([
                'status' => $result->status,
                'error_key' => $result->errorKey,
                'completed_at' => $now,
            ]);

        if ($result->success) {
            $op = (new QueryBuilder($this->connection))
                ->table('extension_operations')
                ->where('id', $operationId)
                ->first();

            if (is_array($op)) {
                $extId = (string)$op['extension_id'];
                $toVersion = (string)$op['to_version'];

                (new QueryBuilder($this->connection))
                    ->table('extension_installations')
                    ->upsert([
                        'extension_id' => $extId,
                        'installed_version' => $toVersion,
                        'source' => 'marketplace',
                        'trust_verdict' => 'verified',
                        'installed_at' => $now,
                        'updated_at' => $now,
                    ], ['extension_id'], ['installed_version', 'updated_at']);
            }
        }
    }

    public function getOperation(int $operationId): ?array
    {
        $row = (new QueryBuilder($this->connection))
            ->table('extension_operations')
            ->where('id', $operationId)
            ->first();

        return is_array($row) ? $row : null;
    }

    public function getOperationByUuid(string $uuid): ?array
    {
        $row = (new QueryBuilder($this->connection))
            ->table('extension_operations')
            ->where('operation_uuid', $uuid)
            ->first();

        return is_array($row) ? $row : null;
    }

    public function listOperations(int $limit = 20, int $offset = 0): array
    {
        return (new QueryBuilder($this->connection))
            ->table('extension_operations', 'o')
            ->select('o.*')
            ->selectSub(function (QueryBuilder $sub): void {
                $sub->table('extension_operation_steps', 's')
                    ->select(QueryBuilder::raw('COUNT(*)'))
                    ->whereColumn('s.operation_id', '=', 'o.id');
            }, 'step_count')
            ->orderBy('o.id', 'DESC')
            ->limit($limit)
            ->offset($offset)
            ->get();
    }

    public function findUnfinishedOperations(): array
    {
        return (new QueryBuilder($this->connection))
            ->table('extension_operations')
            ->where('status', 'running')
            ->get();
    }
}
