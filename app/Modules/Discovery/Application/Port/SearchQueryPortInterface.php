<?php

declare(strict_types=1);

namespace App\Modules\Discovery\Application\Port;

interface SearchQueryPortInterface
{
    public function searchForum(string $query, int $tenantId, ?int $userId, int $page = 1, int $perPage = 20, int $threadPostsPerPage = 20): array;

    public function searchThread(int $threadId, string $query, int $tenantId, ?int $userId, int $page = 1, int $perPage = 20, int $threadPostsPerPage = 20): array;
}
