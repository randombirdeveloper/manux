<?php

declare(strict_types=1);

namespace App\Modules\Discovery\Domain\Repository;

use App\Domain\Entities\ActivityItem;
use App\Domain\Repositories\RepositoryInterface;

interface ActivityItemRepositoryInterface extends RepositoryInterface
{
    public function getFeed(int $limit = 20, int $offset = 0, ?string $tenantId = null): array;
    public function getUserActivities(int $userId, int $limit = 20, int $offset = 0, ?string $tenantId = null): array;
}
