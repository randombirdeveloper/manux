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
        $queueName = $args[0] ?? 'default';
        $maxJobs = isset($args['--once']) ? 1 : 0;

        echo __('cli.output_line', ['prefix' => __('cli.prefix_info'), 'message' => __('cli.processing_queue_channel', ['channel' => $queueName])]) . PHP_EOL;
        $worker = new Worker($this->queue);
        $processed = $worker->processNextJob($queueName) ? 1 : 0;

        echo __('cli.output_line', ['prefix' => __('cli.prefix_ok'), 'message' => __('cli.processed_queue_jobs', ['count' => (string)$processed])]) . PHP_EOL;
        return 0;
    }
}
