<?php

declare(strict_types=1);

namespace App\Modules\Migration\Domain\Contract;

use App\Modules\Migration\Domain\Model\MigrationArtifact;

interface MigrationArtifactRepositoryInterface
{
    public function save(MigrationArtifact $artifact): void;

    public function findByRunAndType(string $runUuid, string $type): ?MigrationArtifact;

    public function listByRun(string $runUuid): array;

    public function deleteByRun(string $runUuid): void;
}
