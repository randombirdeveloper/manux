<?php

declare(strict_types=1);

namespace App\Cqrs\Queries\Admin;

use App\Application\Contracts\EntityStoreInterface;
use App\Domain\Entities\Badge;

final class BadgeQueryService
{
    public function __construct(private readonly EntityStoreInterface $entities)
    {
    }

    public function getBadgesByMinimumReputation(): array
    {
        return $this->entities->findBy(Badge::class, [], ['min_reputation' => 'ASC']);
    }

    public function getBadgeById(int $badgeId): ?Badge
    {
        $badge = $this->entities->find(Badge::class, $badgeId);
        return $badge instanceof Badge ? $badge : null;
    }
}
