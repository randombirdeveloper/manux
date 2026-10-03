<?php

declare(strict_types=1);

namespace App\Modules\Forum\Domain\Repository;

use App\Domain\Entities\ThreadRating;
use App\Domain\Repositories\RepositoryInterface;

interface ThreadRatingRepositoryInterface extends RepositoryInterface
{
    public function findUserRating(int $threadId, int $userId, string $tenantId = 'default'): ?ThreadRating;
    public function findByThread(int $threadId, string $tenantId = 'default'): array;
}
