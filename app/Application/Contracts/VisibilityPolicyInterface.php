<?php

declare(strict_types=1);

namespace App\Application\Contracts;

interface VisibilityPolicyInterface
{
    public function canView(
        int $userId,
        int $userRoleId,
        string $contentType,
        int $contentId,
        string $tenantId = 'default',
        array $context = []
    ): bool;

    public function filterBatch(
        int $userId,
        int $userRoleId,
        array $items,
        string $tenantId = 'default',
        array $globalContext = []
    ): array;
}
