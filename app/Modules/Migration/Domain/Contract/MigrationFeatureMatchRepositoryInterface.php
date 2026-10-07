<?php

declare(strict_types=1);

namespace App\Modules\Migration\Domain\Contract;

use App\Modules\Migration\Domain\Model\MigrationFeatureMatch;

interface MigrationFeatureMatchRepositoryInterface
{
    public function save(MigrationFeatureMatch $match): void;

    public function listByRun(string $runUuid): array;

    public function deleteByRun(string $runUuid): void;
}
