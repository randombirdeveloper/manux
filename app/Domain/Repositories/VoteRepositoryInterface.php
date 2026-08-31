<?php

declare(strict_types=1);

namespace App\Domain\Repositories;

use App\Domain\Entities\Vote;

interface VoteRepositoryInterface extends RepositoryInterface
{
    public function findByUserAndTarget(int $userId, string $votableType, int $votableId): ?Vote;

    public function sumByTarget(string $votableType, int $votableId): int;
}
