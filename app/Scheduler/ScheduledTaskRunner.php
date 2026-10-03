<?php

declare(strict_types=1);

namespace App\Scheduler;

use App\Database\Connection;
use App\Database\Query\QueryBuilder;
use App\Logging\Logger;
use Throwable;

final class ScheduledTaskRunner
{
    private Connection $connection;
    private Logger $logger;

    public function __construct(?Connection $connection = null, ?Logger $logger = null)
    {
        $this->connection = $connection ?? new Connection();
        $this->logger = $logger ?? new Logger();
    }

    public function acquireTaskSlot(string $taskKey, string $tenantId, string $slot): bool
    {
        $now = date('Y-m-d H:i:s');

        try {
            (new QueryBuilder($this->connection))
                ->table('scheduled_task_runs')
                ->insert([
                    'task_key' => $taskKey,
                    'tenant_id' => $tenantId,
                    'scheduled_slot' => $slot,
                    'status' => 'running',
                    'started_at' => $now,
                ]);
            return true;
        } catch (Throwable $e) {
            error_log($e->getMessage());
            return false;
        }
    }

    public function recordSuccess(
        string $taskKey,
        string $tenantId,
        string $slot,
        int $durationMs,
        ?string $summary = null
    ): void {
        $now = date('Y-m-d H:i:s');

        try {
            (new QueryBuilder($this->connection))
                ->table('scheduled_task_runs')
                ->where('task_key', '=', $taskKey)
                ->where('tenant_id', '=', $tenantId)
                ->where('scheduled_slot', '=', $slot)
                ->update([
                    'status' => 'success',
                    'finished_at' => $now,
                    'duration_ms' => $durationMs,
                    'result_summary' => $summary,
                ]);
        } catch (Throwable $e) {
            error_log($e->getMessage());
        }
    }

    public function recordFailure(
        string $taskKey,
        string $tenantId,
        string $slot,
        int $durationMs,
        Throwable|string $error
    ): void {
        $now = date('Y-m-d H:i:s');
        $errorMessage = $error instanceof Throwable ? $error->getMessage() : (string)$error;

        try {
            (new QueryBuilder($this->connection))
                ->table('scheduled_task_runs')
                ->where('task_key', '=', $taskKey)
                ->where('tenant_id', '=', $tenantId)
                ->where('scheduled_slot', '=', $slot)
                ->update([
                    'status' => 'failed',
                    'finished_at' => $now,
                    'duration_ms' => $durationMs,
                    'error' => $errorMessage,
                ]);
        } catch (Throwable $e) {
            error_log($e->getMessage());
        }

        $this->logger->error(__('errors.scheduled_task_failed', ['task' => $taskKey]), [
            'task' => $taskKey,
            'tenant' => $tenantId,
            'slot' => $slot,
            'error' => $errorMessage,
        ]);
    }

    public function executeTask(string $taskKey, string $tenantId, string $slot, callable $task): array
    {
        if (!$this->acquireTaskSlot($taskKey, $tenantId, $slot)) {
            return [
                'status' => 'skipped',
                'task' => $taskKey,
                'tenant' => $tenantId,
                'slot' => $slot,
            ];
        }

        $start = hrtime(true);
        try {
            $result = $task();
            $durationMs = (int)((hrtime(true) - $start) / 1e6);
            $encoded = is_array($result) ? json_encode($result) : null;
            $summary = is_string($result) ? $result : ($encoded !== false && $encoded !== null ? $encoded : 'completed');
            $this->recordSuccess($taskKey, $tenantId, $slot, $durationMs, $summary);

            return [
                'status' => 'success',
                'task' => $taskKey,
                'tenant' => $tenantId,
                'slot' => $slot,
                'duration_ms' => $durationMs,
                'result' => $result,
            ];
        } catch (Throwable $e) {
            $durationMs = (int)((hrtime(true) - $start) / 1e6);
            $this->recordFailure($taskKey, $tenantId, $slot, $durationMs, $e);

            return [
                'status' => 'failed',
                'task' => $taskKey,
                'tenant' => $tenantId,
                'slot' => $slot,
                'duration_ms' => $durationMs,
                'error' => $e->getMessage(),
            ];
        }
    }
}
