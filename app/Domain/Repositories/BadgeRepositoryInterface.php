<?php

declare(strict_types=1);

namespace App\Domain\Repositories;

use App\Modules\Engagement\Domain\Repository\BadgeRepositoryInterface as CanonicalBadgeRepositoryInterface;

interface BadgeRepositoryInterface extends CanonicalBadgeRepositoryInterface, RepositoryInterface
{
    public function findByMinReputation(int $reputation): array;

    public function findByUser(int $userId): array;
}
