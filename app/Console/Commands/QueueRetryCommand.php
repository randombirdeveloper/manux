<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\CommandInterface;
use App\Database\Connection;
use App\Queue\Job;
use App\Queue\JobSerializerInterface;

class QueueRetryCommand implements CommandInterface
{
    private Connection $connection;

    public function __construct(Connection $connection, private JobSerializerInterface $serializer)
    {
        $this->connection = $connection;
    }

    public function getName(): string
    {
        return 'queue:retry';
    }

    public function getDescription(): string
    {
        return __('cli.queue_retry_desc');
    }

    public function execute(array $args): int
    {
        $id = $args[0] ?? 'all';
        $pdo = $this->connection->getPdo();

        if ($id === 'all') {
            $stmt = $pdo->prepare("SELECT * FROM failed_jobs");
            if ($stmt !== false) {
                $stmt->execute();
            }
        } else {
            $stmt = $pdo->prepare("SELECT * FROM failed_jobs WHERE id = :id");
            if ($stmt !== false) {
                $stmt->execute(['id' => (int)$id]);
            }
        }

        $jobs = ($stmt !== false) ? (array)$stmt->fetchAll() : [];
        if (empty($jobs)) {
            echo __('cli.output_line', ['prefix' => __('cli.prefix_info'), 'message' => __('cli.no_failed_jobs')]) . PHP_EOL;
            return 0;
        }

        $count = 0;
        foreach ($jobs as $row) {
            $jobObj = $this->serializer->decode((string)$row['payload']);
            if ($jobObj instanceof Job) {
                $jobObj->attempts = 0;
                $jobObj->handle();
                $count++;

                $delStmt = $pdo->prepare("DELETE FROM failed_jobs WHERE id = :id");
                if ($delStmt !== false) {
                    $delStmt->execute(['id' => $row['id']]);
                }
            }
        }

        echo __('cli.output_line', ['prefix' => __('cli.prefix_ok'), 'message' => __('cli.retried_jobs_success', ['count' => (string)$count])]) . PHP_EOL;
        return 0;
    }
}
