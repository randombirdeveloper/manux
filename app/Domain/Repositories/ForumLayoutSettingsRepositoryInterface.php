<?php

declare(strict_types=1);

namespace App\Domain\Repositories;

use App\Domain\ValueObjects\ForumLayoutMode;

interface ForumLayoutSettingsRepositoryInterface
{
    public function getLayout(string $themeName, string $tenantId = 'default'): ?array;

    public function saveLayout(string $themeName, string $tenantId, ForumLayoutMode $mode, int $expectedVersion): int;
}
