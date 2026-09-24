<?php

declare(strict_types=1);

namespace App\Modules\Experience\Application\Resource;

use App\Database\MemoryPdo;
use PDO;

interface ResourceAdapterInterface
{
    public function getResourceType(): string;

    public function getRequiredPermission(): string;

    public function read(string $tenantId, string $theme): array;

    public function validate(array $mutations, string $tenantId, string $theme): array;

    public function apply(PDO|MemoryPdo $pdo, string $tenantId, string $theme, int $userId, array $mutations): array;

    public function rollback(PDO|MemoryPdo $pdo, string $tenantId, string $theme, int $userId, array $snapshotBefore): void;
}
