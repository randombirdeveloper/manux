<?php

declare(strict_types=1);

namespace App\Modules\Migration\Domain\Contract;

use App\Modules\Migration\Domain\Model\MigrationStep;

interface MigrationStepRepositoryInterface
{
    public function findByRunAndKey(string $runUuid, string $stepKey): ?MigrationStep;

    public function listByRun(string $runUuid): array;

    public function save(MigrationStep $step): void;

    public function deleteByRun(string $runUuid): void;
}
