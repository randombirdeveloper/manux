<?php

declare(strict_types=1);

namespace App\Services\System;

use App\Cache\CounterCacheManager;
use App\Core\Path;
use App\Cqrs\Commands\PublishScheduledContentCommand;
use App\Cqrs\Commands\PublishScheduledContentHandler;
use App\Cqrs\Outbox\OutboxProcessor;
use App\Modules\Forum\Application\Service\ThreadViewBufferService;
use App\Queue\AckableQueueInterface;
use App\Queue\QueueInterface;
use App\Queue\Worker;
use App\Queue\drivers\FileQueueDriver;
use Throwable;

final class HostingTaskRunner
{
    private QueueInterface $queue;
    private string $lockFile;
    private string $heartbeatFile;

    public function __construct(
        ?QueueInterface $queue = null,
        private ?OutboxProcessor $outboxProcessor = null,
        private ?PublishScheduledContentHandler $scheduledContentHandler = null,
        private ?CounterCacheManager $counterCacheManager = null,
        ?string $lockFile = null,
        ?string $heartbeatFile = null,
        private ?ThreadViewBufferService $threadViewBuffer = null
    ) {
        $this->queue = $queue ?? (function_exists('app') && app()->has(QueueInterface::class) ? app(QueueInterface::class) : new FileQueueDriver());
        $this->lockFile = $lockFile ?? Path::storage('framework/hosting-cron.lock');
        $this->heartbeatFile = $heartbeatFile ?? Path::storage('framework/cron_heartbeat.json');
    }

    public function run(
        int $maxSeconds = 45,
        int $maxJobs = 25,
        int $outboxBatchSize = 50,
        bool $runMaintenance = true,
        array $channels = ['default', 'mail', 'media', 'webhooks', 'search']
    ): array {
        $startTime = microtime(true);
        $maxSeconds = max(1, min(300, $maxSeconds));
        $maxJobs = max(1, min(500, $maxJobs));
        $outboxBatchSize = max(1, min(200, $outboxBatchSize));
        $channels = !empty($channels) ? $channels : ['default'];

        $lockDir = dirname($this->lockFile);
        if (!is_dir($lockDir)) {
            @mkdir($lockDir, 0775, true);
        }

        $fp = @fopen($this->lockFile, 'c+');
        if ($fp === false || !flock($fp, LOCK_EX | LOCK_NB)) {
            if (is_resource($fp)) {
                fclose($fp);
            }
            return [
                'status' => 'locked',
                'processed_jobs' => 0,
                'outbox_processed' => 0,
                'scheduled_threads_published' => 0,
                'scheduled_announcements_published' => 0,
                'counter_flushed' => 0,
                'cleaned_sessions' => 0,
                'cleaned_locks' => 0,
                'tasks_run' => 0,
                'elapsed_seconds' => 0.0,
            ];
        }

        try {
            $tasksRun = 0;
            $outboxProcessed = $this->processOutbox($outboxBatchSize);
            if ($outboxProcessed > 0) {
                $tasksRun++;
            }
            if ($this->reclaimExpiredJobs($channels)) {
                $tasksRun++;
            }

            $processedJobs = $this->processQueue($maxSeconds, $maxJobs, $startTime, $channels);
            [$threadsPublished, $announcementsPublished] = $this->processScheduledContent();
            if ($threadsPublished > 0 || $announcementsPublished > 0) {
                $tasksRun++;
            }

            $counterFlushed = $this->flushCounters();
            if ($counterFlushed > 0) {
                $tasksRun++;
            }

            $cleanedSessions = 0;
            $cleanedLocks = 0;
            if ($runMaintenance && (microtime(true) - $startTime) < $maxSeconds) {
                $cleanedSessions = $this->cleanExpiredSessions();
                $cleanedLocks = $this->cleanExpiredLocks();
                $tasksRun++;
            }

            $result = [
                'status' => 'completed',
                'processed_jobs' => $processedJobs,
                'outbox_processed' => $outboxProcessed,
                'scheduled_threads_published' => $threadsPublished,
                'scheduled_announcements_published' => $announcementsPublished,
                'counter_flushed' => $counterFlushed,
                'cleaned_sessions' => $cleanedSessions,
                'cleaned_locks' => $cleanedLocks,
                'tasks_run' => $tasksRun,
                'elapsed_seconds' => round(microtime(true) - $startTime, 2),
                'timestamp' => time(),
                'datetime' => date('Y-m-d H:i:s'),
                'memory_bytes' => memory_get_usage(true),
            ];

            $this->writeHeartbeat($result);
            return $result;
        } finally {
            flock($fp, LOCK_UN);
            fclose($fp);
        }
    }

    public static function shouldRunOpportunistic(int $intervalSeconds = 60, ?string $heartbeatFile = null): bool
    {
        $file = $heartbeatFile ?? Path::storage('framework/cron_heartbeat.json');
        if (!file_exists($file)) {
            return true;
        }
        $mtime = @filemtime($file);
        return $mtime === false || (time() - $mtime) >= max(5, $intervalSeconds);
    }

    public static function runOpportunisticIfNeeded(int $intervalSeconds = 60, ?string $heartbeatFile = null): ?array
    {
        if (!self::shouldRunOpportunistic($intervalSeconds, $heartbeatFile)) {
            return null;
        }
        return (new self(heartbeatFile: $heartbeatFile))->run(2, 5, 15, false);
    }

    private function processOutbox(int $batchSize): int
    {
        try {
            $processor = $this->outboxProcessor
                ?? (function_exists('app') && app()->has(OutboxProcessor::class) ? app(OutboxProcessor::class) : new OutboxProcessor());
            return $processor->processPending($batchSize);
        } catch (Throwable) {
            return 0;
        }
    }

    private function reclaimExpiredJobs(array $channels): bool
    {
        try {
            if ($this->queue instanceof AckableQueueInterface) {
                foreach ($channels as $channel) {
                    $this->queue->reclaimExpired((string)$channel, 120);
                }
                return true;
            }
        } catch (Throwable) {
            return false;
        }
        return false;
    }

    private function processQueue(int $maxSeconds, int $maxJobs, float $startTime, array $channels): int
    {
        $jobsProcessed = 0;
        try {
            $worker = new Worker($this->queue);
            while ($jobsProcessed < $maxJobs && (microtime(true) - $startTime) < $maxSeconds) {
                $processedAny = false;
                foreach ($channels as $channel) {
                    if ((microtime(true) - $startTime) >= $maxSeconds || $jobsProcessed >= $maxJobs) {
                        break 2;
                    }
                    if ($worker->processNextJob((string)$channel)) {
                        $jobsProcessed++;
                        $processedAny = true;
                    }
                }
                if (!$processedAny) {
                    break;
                }
            }
        } catch (Throwable) {
            return $jobsProcessed;
        }
        return $jobsProcessed;
    }

    private function processScheduledContent(): array
    {
        try {
            $handler = $this->scheduledContentHandler;
            if ($handler === null && function_exists('app')) {
                if (app()->has(PublishScheduledContentHandler::class)) {
                    $handler = app(PublishScheduledContentHandler::class);
                } elseif (app()->has(\App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface::class)) {
                    $handler = new PublishScheduledContentHandler();
                }
            }
            if ($handler instanceof PublishScheduledContentHandler) {
                $res = $handler->handle(new PublishScheduledContentCommand());
                return [(int)($res['threads_published'] ?? 0), (int)($res['announcements_published'] ?? 0)];
            }
        } catch (Throwable) {
            return [0, 0];
        }
        return [0, 0];
    }

    private function flushCounters(): int
    {
        $flushed = 0;
        try {
            $manager = $this->counterCacheManager
                ?? (function_exists('app') && app()->has(CounterCacheManager::class) ? app(CounterCacheManager::class) : null);
            if ($manager instanceof CounterCacheManager) {
                $flushed += $manager->flushToDatabase();
            }
        } catch (Throwable) {
            $flushed += 0;
        }
        try {
            if ($this->threadViewBuffer instanceof ThreadViewBufferService) {
                $flushed += $this->threadViewBuffer->flush();
            }
        } catch (Throwable) {
            $flushed += 0;
        }
        return $flushed;
    }

    private function cleanExpiredSessions(): int
    {
        $cleaned = 0;
        $ttl = 86400 * 7;
        $now = time();
        foreach ([Path::storage('sessions'), Path::storage('framework/sessions')] as $sessionDir) {
            if (!is_dir($sessionDir)) {
                continue;
            }
            foreach (glob($sessionDir . '/*') ?: [] as $file) {
                if (is_file($file) && ($now - (int)@filemtime($file)) > $ttl && @unlink($file)) {
                    $cleaned++;
                }
            }
        }
        return $cleaned;
    }

    private function cleanExpiredLocks(): int
    {
        $lockDir = Path::storage('locks');
        if (!is_dir($lockDir)) {
            return 0;
        }
        $cleaned = 0;
        $now = time();
        foreach (glob($lockDir . '/*.lock') ?: [] as $file) {
            if (basename($file) !== basename($this->lockFile) && is_file($file) && ($now - (int)@filemtime($file)) > 3600 && @unlink($file)) {
                $cleaned++;
            }
        }
        return $cleaned;
    }

    private function writeHeartbeat(array $result): void
    {
        $dir = dirname($this->heartbeatFile);
        if (!is_dir($dir)) {
            @mkdir($dir, 0775, true);
        }
        @file_put_contents($this->heartbeatFile, (string)json_encode($result, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT), LOCK_EX);
    }
}
