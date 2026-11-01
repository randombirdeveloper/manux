<?php

declare(strict_types=1);

namespace App\Cqrs\Queries;

use App\Cqrs\QueryHandlerInterface;
use App\Modules\Engagement\Domain\Repository\BadgeRepositoryInterface;

class GetAvailableBadgesHandler implements QueryHandlerInterface
{
    private BadgeRepositoryInterface $badges;

    public function __construct(?BadgeRepositoryInterface $badges = null)
    {
        $this->badges = $badges ?? app(BadgeRepositoryInterface::class);
    }

    public function handle(object $query): array
    {
        if (!$query instanceof GetAvailableBadgesQuery) {
            throw new \InvalidArgumentException('Expected instance of ' . GetAvailableBadgesQuery::class);
        }

        if ($query->minReputation !== null) {
            return $this->badges->findByMinReputation($query->minReputation);
        }

        return $this->badges->findAll();
    }
}
