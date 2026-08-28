<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Console\CommandInterface;
use App\Database\Connection;
use App\Queue\Job;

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
            echo "[ INFO ] " . __('cli.no_failed_jobs') . "\n";
            return 0;
        }

        $count = 0;
        foreach ($jobs as $row) {
            $jobObj = @unserialize($row['payload'], ['allowed_classes' => true]);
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

        echo "[ OK ] " . __('cli.retried_jobs_success', ['count' => (string)$count]) . "\n";
        return 0;
    }
}

