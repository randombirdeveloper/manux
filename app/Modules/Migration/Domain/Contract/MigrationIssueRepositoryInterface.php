<?php

declare(strict_types=1);

namespace App\Modules\Migration\Domain\Contract;

use App\Modules\Migration\Domain\Model\MigrationIssue;

interface MigrationIssueRepositoryInterface
{
    public function recordIssue(
        string $runUuid,
        string $stepKey,
        string $severity,
        string $issueCode,
        string $message,
        ?string $entityType = null,
        ?string $sourceId = null,
        ?string $rawPayload = null
    ): void;

    public function listByRun(string $runUuid, ?string $severity = null): array;

    public function countCritical(string $runUuid): int;

    public function countWarnings(string $runUuid): int;

    public function acknowledgeAll(string $runUuid): void;

    public function deleteByRun(string $runUuid): void;
}
