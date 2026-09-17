<?php

declare(strict_types=1);

namespace App\Domain\Repositories;

use App\Domain\Entities\ProfileVisitor;

interface ProfileVisitorRepositoryInterface extends RepositoryInterface
{
    public function recordVisit(int $profileUserId, int $visitorUserId): void;

    public function getRecentVisitors(int $profileUserId, int $limit = 20): array;

    public function getVisitorCount(int $profileUserId): int;
}
