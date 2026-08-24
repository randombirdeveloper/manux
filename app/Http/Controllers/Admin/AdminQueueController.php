<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Database\EntityManager;
use App\Http\Controllers\Api\V1\ApiController;
use App\Http\Psr7Request;
use App\Http\Psr7Response;

class AdminQueueController extends ApiController
{
    private EntityManager $em;

    public function __construct(?EntityManager $em = null)
    {
        $this->em = $em ?? new EntityManager();
    }

    public function stats(Psr7Request $request): Psr7Response
    {
        // Query failed jobs count and queue status
        $failedJobs = $this->em->getConnection()->getPdo()->query("SELECT COUNT(*) as count FROM failed_jobs")->fetch()['count'] ?? 0;

        return $this->jsonResponse([
            'queue' => 'default',
            'failed_jobs_count' => (int)$failedJobs,
            'status' => 'active',
        ]);
    }
}
