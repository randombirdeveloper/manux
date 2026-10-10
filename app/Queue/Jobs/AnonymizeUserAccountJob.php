<?php

declare(strict_types=1);

namespace App\Queue\Jobs;

use App\Database\Connection;
use App\Privacy\DataDeletionService;
use App\Queue\Job;

final class AnonymizeUserAccountJob extends Job
{
    public int|string $userId;
    public ?string $tenantId;
    public bool $hardDelete;

    public function __construct(int|string $userId = 0, ?string $tenantId = null, bool $hardDelete = false)
    {
        $this->userId = $userId;
        $this->tenantId = $tenantId;
        $this->hardDelete = $hardDelete;
        $this->queue = 'default';
    }

    public function handle(): void
    {
        $service = new DataDeletionService(Connection::getSharedInstance());
        if ($this->hardDelete) {
            $service->hardDeleteUser($this->userId, $this->tenantId);
        } else {
            $service->anonymizeUser($this->userId, $this->tenantId);
        }
    }
}
