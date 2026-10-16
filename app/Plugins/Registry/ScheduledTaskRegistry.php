<?php

declare(strict_types=1);

namespace App\Plugins\Registry;

use App\Core\Container;
use App\Core\Path;
use App\Plugins\Contracts\ScheduledTaskContributorInterface;
use DateTimeImmutable;
use DateTimeZone;
use Framework\Contracts\Extension\ExtensionFeatureAvailabilityInterface;

final class ScheduledTaskRegistry
{
    private static ?self $instance = null;
    private array $tasks = [];
    private array $runLogs = [];
    private array $runningLocks = [];

    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public static function setInstance(?self $instance): void
    {
        self::$instance = $instance;
    }

    public function registerTask(string $pluginId, string $taskName, callable $handler, string $expression = '* * * * *'): void
    {
        $this->tasks[$pluginId . '.' . $taskName] = [
            'plugin_id' => $pluginId,
            'name' => $taskName,
            'handler' => $handler,
            'expression' => $expression,
        ];
    }

    public function getTasks(): array
    {
        return $this->tasks;
    }

    public function getTask(string $key): ?array
    {
        return $this->tasks[$key] ?? null;
    }

    public function getRunLogs(): array
    {
        return $this->runLogs;
    }

    public function getTaskLog(string $key): ?array
    {
        return $this->runLogs[$key] ?? null;
    }

    public function runActiveTasks(?Container $container = null, ?ExtensionFeatureAvailabilityInterface $availability = null, bool $force = false, ?DateTimeImmutable $currentTime = null, ?DateTimeZone $timeZone = null): array
    {
        if ($availability === null && function_exists('app') && app()->hasBindingOrInstance(ExtensionFeatureAvailabilityInterface::class)) {
            $resolved = app(ExtensionFeatureAvailabilityInterface::class);
            $availability = $resolved instanceof ExtensionFeatureAvailabilityInterface ? $resolved : null;
        }
        $results = [];

        foreach ($this->tasks as $key => $task) {
            $pluginId = $task['plugin_id'];
            if ($availability !== null && !$availability->isExtensionActive($pluginId)) {
                continue;
            }

            $expression = (string)($task['expression'] ?? '* * * * *');
            if (!$force && !CronExpressionEvaluator::isDue($expression, $currentTime, $timeZone)) {
                continue;
            }

            if (!$this->acquireLock($key)) {
                $results[$key] = [
                    'status' => 'skipped',
                    'reason' => 'locked',
                ];
                continue;
            }

            $startTime = microtime(true);
            try {
                $handler = $task['handler'];
                $res = $handler($container);
                $durationMs = round((microtime(true) - $startTime) * 1000, 2);

                $results[$key] = [
                    'status' => 'success',
                    'result' => $res,
                    'duration_ms' => $durationMs,
                ];

                $this->recordRunLog($key, 'success', $durationMs, null, $res);
            } catch (\Throwable $e) {
                $durationMs = round((microtime(true) - $startTime) * 1000, 2);
                error_log($e->getMessage());

                $results[$key] = [
                    'status' => 'error',
                    'error' => $e->getMessage(),
                    'duration_ms' => $durationMs,
                ];

                $this->recordRunLog($key, 'error', $durationMs, $e->getMessage(), null);
            } finally {
                $this->releaseLock($key);
            }
        }

        return $results;
    }

    public function isLocked(string $taskKey): bool
    {
        return !empty($this->runningLocks[$taskKey]);
    }

    public function acquireLock(string $taskKey): bool
    {
        if ($this->isLocked($taskKey)) {
            return false;
        }

        $lockDir = Path::storage('framework/locks');
        if (!is_dir($lockDir)) {
            mkdir($lockDir, 0777, true);
        }

        $safeKey = preg_replace('/[^a-zA-Z0-9_-]/', '_', $taskKey);
        $lockFile = $lockDir . '/task_' . $safeKey . '.lock';

        $handle = fopen($lockFile, 'c+');
        if ($handle === false) {
            return false;
        }

        if (!flock($handle, LOCK_EX | LOCK_NB)) {
            fclose($handle);
            return false;
        }

        $this->runningLocks[$taskKey] = [
            'handle' => $handle,
            'file' => $lockFile,
            'started_at' => microtime(true),
        ];

        return true;
    }

    public function releaseLock(string $taskKey): void
    {
        if (isset($this->runningLocks[$taskKey])) {
            $lockData = $this->runningLocks[$taskKey];
            if (is_resource($lockData['handle'] ?? null)) {
                flock($lockData['handle'], LOCK_UN);
                fclose($lockData['handle']);
            }
            if (isset($lockData['file']) && file_exists($lockData['file'])) {
                @unlink($lockData['file']);
            }
            unset($this->runningLocks[$taskKey]);
        }
    }

    private function recordRunLog(string $taskKey, string $status, float $durationMs, ?string $errorMessage, mixed $result): void
    {
        $existing = $this->runLogs[$taskKey] ?? [
            'run_count' => 0,
            'success_count' => 0,
            'error_count' => 0,
        ];

        $existing['last_run_at'] = (new DateTimeImmutable())->format('Y-m-d H:i:s');
        $existing['last_status'] = $status;
        $existing['last_duration_ms'] = $durationMs;
        $existing['last_error'] = $errorMessage;
        $existing['run_count']++;
        if ($status === 'success') {
            $existing['success_count']++;
        } else {
            $existing['error_count']++;
        }

        $this->runLogs[$taskKey] = $existing;
    }

    public function collectFromPlugins(array $plugins): void
    {
        foreach ($plugins as $plugin) {
            if ($plugin instanceof ScheduledTaskContributorInterface) {
                $slug = is_callable([$plugin, 'getSlug']) ? (string)$plugin->getSlug() : (method_exists($plugin, 'getName') ? $plugin->getName() : '');
                $tasks = $plugin->getScheduledTasks();
                foreach ($tasks as $taskName => $taskConfig) {
                    if (is_callable($taskConfig)) {
                        $this->registerTask($slug, (string)$taskName, $taskConfig);
                    } elseif (is_array($taskConfig) && isset($taskConfig['handler']) && is_callable($taskConfig['handler'])) {
                        $this->registerTask($slug, (string)$taskName, $taskConfig['handler'], (string)($taskConfig['expression'] ?? '* * * * *'));
                    }
                }
            }
        }
    }

    public function unregisterOwner(string $pluginId): void
    {
        foreach ($this->tasks as $key => $task) {
            if (($task['plugin_id'] ?? null) === $pluginId) {
                unset($this->tasks[$key]);
            }
        }
    }

    public function clear(): void
    {
        foreach (array_keys($this->runningLocks) as $key) {
            $this->releaseLock((string)$key);
        }
        $this->tasks = [];
        $this->runLogs = [];
        $this->runningLocks = [];
    }
}
