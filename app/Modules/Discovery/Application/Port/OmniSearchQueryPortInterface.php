<?php

declare(strict_types=1);

namespace App\Modules\Discovery\Application\Port;

interface OmniSearchQueryPortInterface
{
    public function searchThreads(string $likePattern, string $tenantStr, ?array $allowedCategories, int $limit): array;

    public function searchPosts(string $likePattern, string $tenantStr, ?array $allowedCategories, int $limit): array;

    public function searchAnimeSchedules(string $likePattern, string $tenantStr, int $limit): array;

    public function searchUsers(string $likePattern, int $limit): array;
}
