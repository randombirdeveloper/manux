<?php

declare(strict_types=1);

namespace App\Modules\Experience\Domain\Repository;

use App\Domain\ValueObjects\ForumLayoutMode;

interface ForumLayoutSettingsRepositoryInterface
{
    public function getLayout(string $themeName, string $tenantId = 'default'): ?array;

    public function saveLayout(string $themeName, string $tenantId, ForumLayoutMode $mode, int $expectedVersion): int;
}
