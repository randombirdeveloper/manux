<?php

declare(strict_types=1);

namespace App\Modules\Migration\Domain\Contract;

use App\Modules\Migration\Domain\Model\MigrationRun;

interface MigrationRunRepositoryInterface
{
    public function findByUuid(string $uuid): ?MigrationRun;

    public function findLatestActiveByTenant(int $tenantId): ?MigrationRun;

    public function listAll(int $tenantId = 1, int $limit = 50, int $offset = 0): array;

    public function save(MigrationRun $run): void;

    public function delete(string $uuid): void;
}
