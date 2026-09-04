<?php

declare(strict_types=1);

namespace App\Modules\Engagement\Domain\Repository;

use App\Domain\Entities\Vote;

interface VoteRepositoryInterface
{
    public function find(int $id): ?Vote;

    public function findByUserAndTarget(int $userId, string $votableType, int $votableId): ?Vote;

    public function sumByTarget(string $votableType, int $votableId): int;

    public function save(object $vote): void;

    public function delete(object $vote): void;
}
