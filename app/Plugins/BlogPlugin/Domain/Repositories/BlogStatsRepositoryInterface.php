<?php

declare(strict_types=1);

namespace App\Plugins\BlogPlugin\Domain\Repositories;

interface BlogStatsRepositoryInterface
{
    public function recordView(string $tenantId, int $postId, string $ipAddress): bool;
    public function getPopularPostIds(string $tenantId, int $days = 30, int $limit = 5): array;
    public function getDailyStats(string $tenantId, int $postId, int $days = 30): array;
    public function getTotalViews(string $tenantId): int;
}
