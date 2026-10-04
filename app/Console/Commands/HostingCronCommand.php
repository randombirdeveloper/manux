<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\CommandInterface;
use App\Queue\AckableQueueInterface;
use App\Queue\QueueInterface;
use App\Queue\Worker;
use App\Queue\drivers\FileQueueDriver;
use Throwable;

final class HostingCronCommand implements CommandInterface
{
    private QueueInterface $queue;

    public function __construct(?QueueInterface $queue = null)
    {
        $this->queue = $queue ?? (function_exists('app') && app()->has(QueueInterface::class) ? app(QueueInterface::class) : new FileQueueDriver());
    }

    public function getName(): string
    {
        return 'hosting:cron';
    }

    public function getDescription(): string
    {
        return __('cli.hosting_cron_desc');
    }

    public function execute(array $args): int
    {
        $startTime = microtime(true);
        $maxJobs = 50;
        $maxSeconds = 50;
        $channels = ['default', 'mail', 'media', 'webhooks', 'search'];

        foreach ($args as $key => $value) {
            $arg = is_string($key) ? $key : (is_string($value) ? $value : '');
            if (str_starts_with($arg, '--max-jobs=')) {
                $maxJobs = max(1, (int)substr($arg, 11));
            } elseif ($key === '--max-jobs') {
                $maxJobs = max(1, (int)$value);
            } elseif (str_starts_with($arg, '--max-seconds=')) {
                $maxSeconds = max(1, (int)substr($arg, 14));
            } elseif ($key === '--max-seconds') {
                $maxSeconds = max(1, (int)$value);
            } elseif (str_starts_with($arg, '--channels=')) {
                $channels = array_filter(array_map('trim', explode(',', substr($arg, 11))));
            } elseif ($key === '--channels' && is_string($value)) {
                $channels = array_filter(array_map('trim', explode(',', $value)));
            }
        }

        $lockFile = \App\Core\Path::storage('framework/hosting-cron.lock');
        $lockDir = dirname($lockFile);
        if (!is_dir($lockDir)) {
            @mkdir($lockDir, 0755, true);
        }

        $fp = fopen($lockFile, 'c+');
        if ($fp === false || !flock($fp, LOCK_EX | LOCK_NB)) {
            if ($fp !== false) {
                fclose($fp);
            }
            echo __('cli.output_line', ['prefix' => __('cli.prefix_info'), 'message' => __('cli.hosting_cron_locked')]) . PHP_EOL;
            return 0;
        }

        try {
            $this->recordHeartbeat();
            $tasksRun = $this->runScheduledMaintenance($channels);

            $worker = new Worker($this->queue);
            $jobsProcessed = 0;

            while ($jobsProcessed < $maxJobs) {
                if (microtime(true) - $startTime >= $maxSeconds) {
                    break;
                }

                $processedAny = false;
                foreach ($channels as $channel) {
                    if (microtime(true) - $startTime >= $maxSeconds || $jobsProcessed >= $maxJobs) {
                        break 2;
                    }

                    if ($worker->processNextJob($channel)) {
                        $jobsProcessed++;
                        $processedAny = true;
                    }
                }

                if (!$processedAny) {
                    break;
                }
            }

            $duration = round(microtime(true) - $startTime, 2);
            $message = __('cli.hosting_cron_finished', [
                'seconds' => (string)$duration,
                'jobs' => (string)$jobsProcessed,
                'tasks' => (string)$tasksRun,
            ]);

            echo __('cli.output_line', ['prefix' => __('cli.prefix_ok'), 'message' => $message]) . PHP_EOL;
            return 0;
        } finally {
            flock($fp, LOCK_UN);
            fclose($fp);
        }
    }

    private function recordHeartbeat(): void
    {
        $heartbeatFile = \App\Core\Path::storage('framework/cron_heartbeat.json');
        $payload = [
            'timestamp' => time(),
            'datetime' => date('Y-m-d H:i:s'),
            'memory_bytes' => memory_get_usage(true),
        ];
        file_put_contents($heartbeatFile, (string)json_encode($payload, JSON_PRETTY_PRINT));
    }

    private function runScheduledMaintenance(array $channels): int
    {
        $tasksCount = 0;

        try {
            if ($this->queue instanceof AckableQueueInterface) {
                foreach ($channels as $channel) {
                    $this->queue->reclaimExpired($channel, 120);
                }
                $tasksCount++;
            }
        } catch (Throwable $e) {
            error_log($e->getMessage());
        }

        try {
            $sessionsDir = \App\Core\Path::storage('framework/sessions');
            if (is_dir($sessionsDir)) {
                $files = glob($sessionsDir . '/*') ?: [];
                $expiryThreshold = time() - (86400 * 7);
                foreach ($files as $file) {
                    if (is_file($file) && filemtime($file) < $expiryThreshold) {
                        @unlink($file);
                    }
                }
                $tasksCount++;
            }
        } catch (Throwable $e) {
            error_log($e->getMessage());
        }

        return $tasksCount;
    }
}
