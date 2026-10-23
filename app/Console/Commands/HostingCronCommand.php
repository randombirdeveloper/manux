<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\CommandInterface;
use App\Queue\QueueInterface;
use App\Queue\drivers\FileQueueDriver;
use App\Services\System\HostingTaskRunner;

final class HostingCronCommand implements CommandInterface
{
    private QueueInterface $queue;
    private ?HostingTaskRunner $runner;

    public function __construct(?QueueInterface $queue = null, ?HostingTaskRunner $runner = null)
    {
        $this->queue = $queue ?? (function_exists('app') && app()->has(QueueInterface::class) ? app(QueueInterface::class) : new FileQueueDriver());
        $this->runner = $runner;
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
        $maxJobs = 50;
        $maxSeconds = 50;
        $outboxBatch = 50;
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
            } elseif (str_starts_with($arg, '--outbox-batch=')) {
                $outboxBatch = max(1, (int)substr($arg, 15));
            } elseif ($key === '--outbox-batch') {
                $outboxBatch = max(1, (int)$value);
            } elseif (str_starts_with($arg, '--channels=')) {
                $channels = array_filter(array_map('trim', explode(',', substr($arg, 11))));
            } elseif ($key === '--channels' && is_string($value)) {
                $channels = array_filter(array_map('trim', explode(',', $value)));
            }
        }

        $runner = $this->runner ?? new HostingTaskRunner($this->queue);
        $result = $runner->run($maxSeconds, $maxJobs, $outboxBatch, true, $channels);

        if (($result['status'] ?? '') === 'locked') {
            echo __('cli.output_line', [
                'prefix' => __('cli.prefix_info'),
                'message' => __('cli.hosting_cron_locked'),
            ]) . PHP_EOL;
            return 0;
        }

        $message = __('cli.hosting_cron_finished', [
            'seconds' => (string)($result['elapsed_seconds'] ?? 0),
            'jobs' => (string)($result['processed_jobs'] ?? 0),
            'tasks' => (string)($result['tasks_run'] ?? 0),
        ]);

        echo __('cli.output_line', [
            'prefix' => __('cli.prefix_ok'),
            'message' => $message,
        ]) . PHP_EOL;

        return 0;
    }
}
