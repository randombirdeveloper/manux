<?php

declare(strict_types=1);

namespace App\Cqrs\Queries\Admin;

use App\Domain\Entities\Badge;
use App\Modules\Engagement\Domain\Repository\BadgeRepositoryInterface;

final class BadgeQueryService
{
    public function __construct(private readonly BadgeRepositoryInterface $badges)
    {
    }

    public function getBadgesByMinimumReputation(): array
    {
        return $this->badges->findBy([], ['min_reputation' => 'ASC']);
    }

    public function getBadgeById(int $badgeId): ?Badge
    {
        $badge = $this->badges->find($badgeId);
        return $badge instanceof Badge ? $badge : null;
    }
}
