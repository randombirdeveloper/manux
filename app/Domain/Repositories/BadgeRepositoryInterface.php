<?php

declare(strict_types=1);

namespace App\Domain\Repositories;

use App\Domain\Entities\Badge;

interface BadgeRepositoryInterface extends RepositoryInterface
{
    public function findByMinReputation(int $reputation): array;

    public function findByUser(int $userId): array;
}
