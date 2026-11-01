<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Modules\Operations\Domain\Repository\FailedJobRepositoryInterface;
use App\Console\CommandInterface;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Infrastructure\Persistence\EntityFailedJobRepository;
use App\Queue\Job;
use App\Queue\JobSerializerInterface;

class QueueRetryCommand implements CommandInterface
{
    private FailedJobRepositoryInterface $failedJobs;

    public function __construct(
        FailedJobRepositoryInterface|Connection $repositoryOrConnection,
        private JobSerializerInterface $serializer
    ) {
        if ($repositoryOrConnection instanceof FailedJobRepositoryInterface) {
            $this->failedJobs = $repositoryOrConnection;
        } else {
            $this->failedJobs = new EntityFailedJobRepository(new EntityManager($repositoryOrConnection));
        }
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

        if ($id === 'all') {
            $jobs = $this->failedJobs->all();
        } else {
            $single = $this->failedJobs->findById((int)$id);
            $jobs = $single !== null ? [$single] : [];
        }

        if (empty($jobs)) {
            echo __('cli.output_line', ['prefix' => __('cli.prefix_info'), 'message' => __('cli.no_failed_jobs')]) . PHP_EOL;
            return 0;
        }

        $count = 0;
        foreach ($jobs as $row) {
            $jobObj = $this->serializer->decode((string)$row->payload);
            if ($jobObj instanceof Job) {
                $jobObj->attempts = 0;
                $jobObj->handle();
                $count++;
                $this->failedJobs->delete($row);
            }
        }

        echo __('cli.output_line', ['prefix' => __('cli.prefix_ok'), 'message' => __('cli.retried_jobs_success', ['count' => (string)$count])]) . PHP_EOL;
        return 0;
    }
}
