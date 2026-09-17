<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\CommandInterface;
use App\Queue\QueueInterface;
use App\Queue\Worker;

class QueueWorkCommand implements CommandInterface
{
    private QueueInterface $queue;

    public function __construct(QueueInterface $queue)
    {
        $this->queue = $queue;
    }

    public function getName(): string
    {
        return 'queue:work';
    }

    public function getDescription(): string
    {
        return __('cli.queue_work_desc');
    }

    public function execute(array $args): int
    {
        $queueName = 'default';
        $sleep = 2;
        $maxJobs = 0;
        $maxSeconds = 0;
        $memory = 128;
        $once = false;

        if (isset($args['--once']) || in_array('--once', $args, true)) {
            $once = true;
        }

        foreach ($args as $key => $value) {
            $arg = is_string($key) ? $key : (is_string($value) ? $value : '');
            if ($arg === '--once' || $key === '--once') {
                $once = true;
            } elseif (str_starts_with($arg, '--queue=')) {
                $queueName = substr($arg, 8);
            } elseif ($key === '--queue' && is_string($value)) {
                $queueName = $value;
            } elseif (str_starts_with($arg, '--sleep=')) {
                $sleep = max(1, (int)substr($arg, 8));
            } elseif ($key === '--sleep') {
                $sleep = max(1, (int)$value);
            } elseif (str_starts_with($arg, '--max-jobs=')) {
                $maxJobs = max(1, (int)substr($arg, 11));
            } elseif ($key === '--max-jobs') {
                $maxJobs = max(1, (int)$value);
            } elseif (str_starts_with($arg, '--max-seconds=')) {
                $maxSeconds = max(1, (int)substr($arg, 14));
            } elseif ($key === '--max-seconds') {
                $maxSeconds = max(1, (int)$value);
            } elseif (str_starts_with($arg, '--memory=')) {
                $memory = max(16, (int)substr($arg, 9));
            } elseif ($key === '--memory') {
                $memory = max(16, (int)$value);
            } elseif (is_string($value) && !str_starts_with($value, '--') && is_int($key)) {
                $queueName = $value;
            }
        }

        echo __('cli.output_line', ['prefix' => __('cli.prefix_info'), 'message' => __('cli.processing_queue_channel', ['channel' => $queueName])]) . PHP_EOL;
        $worker = new Worker($this->queue);

        if ($once) {
            $processed = $worker->processNextJob($queueName) ? 1 : 0;
            echo __('cli.output_line', ['prefix' => __('cli.prefix_ok'), 'message' => __('cli.processed_queue_jobs', ['count' => (string)$processed])]) . PHP_EOL;
            return 0;
        }

        $worker->work($queueName, $sleep, $maxJobs, $maxSeconds, $memory);
        return 0;
    }
}
