<?php

declare(strict_types=1);

namespace App\Plugins\ForumOverviewPlugin\DTO;

final class OverviewQuery
{
    public function __construct(
        public readonly string $tenantKey,
        public readonly int $visitorRoleId,
        public readonly array $blocks,
        public readonly array $limits = [],
        public readonly string $categoryFilterMode = 'all',
        public readonly array $categoryFilterIds = [],
        public readonly int $popularityPeriodDays = 30,
        public readonly int $onlineWindowMinutes = 15
    ) {
    }

    public function getLimit(string $block, int $default = 5): int
    {
        return $this->limits[$block] ?? $default;
    }
}
