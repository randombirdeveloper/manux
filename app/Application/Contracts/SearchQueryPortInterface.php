<?php

declare(strict_types=1);

namespace App\Application\Contracts;

interface SearchQueryPortInterface
{
    public function query(
        string $searchTerm,
        string $tenantId = 'default',
        ?int $userId = null,
        int $userRoleId = 1,
        array $filters = [],
        int $limit = 20,
        int $offset = 0
    ): array;
}
