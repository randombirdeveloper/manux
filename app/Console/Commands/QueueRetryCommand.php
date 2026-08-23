<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\CommandInterface;
use App\Database\Connection;

class QueueRetryCommand implements CommandInterface
{
    private Connection $connection;

    public function __construct(Connection $connection)
    {
        $this->connection = $connection;
    }

    public function getName(): string
    {
        return 'queue:retry';
    }

    public function getDescription(): string
    {
        return 'Retry failed queue jobs from failed_jobs table';
    }

    public function execute(array $args): int
    {
        $id = $args[0] ?? 'all';
        $pdo = $this->connection->getPdo();

        if ($id === 'all') {
            $stmt = $pdo->prepare("SELECT * FROM failed_jobs");
            $stmt->execute();
        } else {
            $stmt = $pdo->prepare("SELECT * FROM failed_jobs WHERE id = :id");
            $stmt->execute(['id' => (int)$id]);
        }

        $jobs = $stmt->fetchAll();
        if (empty($jobs)) {
            echo "[ INFO ] No failed jobs found to retry.\n";
            return 0;
        }

        $count = 0;
        foreach ($jobs as $row) {
            $jobObj = @unserialize($row['payload']);
            if ($jobObj instanceof \App\Queue\Job) {
                $jobObj->attempts = 0;
                $jobObj->handle();
                $count++;

                $delStmt = $pdo->prepare("DELETE FROM failed_jobs WHERE id = :id");
                $delStmt->execute(['id' => $row['id']]);
            }
        }

        echo "[ OK ] Retried and resolved {$count} failed jobs successfully.\n";
        return 0;
    }
}
