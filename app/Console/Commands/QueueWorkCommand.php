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
        return 'Process jobs on the queue';
    }

    public function execute(array $args): int
    {
        $queueName = $args[0] ?? 'default';
        $maxJobs = isset($args['--once']) ? 1 : 0;

        echo "[ INFO ] Processing queue jobs for channel '{$queueName}'...\n";
        $worker = new Worker($this->queue);
        $processed = $worker->work($queueName, $maxJobs);

        echo "[ OK ] Processed {$processed} jobs.\n";
        return 0;
    }
}

