<?php

declare(strict_types=1);

namespace App\Modules\Migration\Domain\Contract;

use App\Modules\Migration\Domain\DTO\BatchImportResult;
use App\Modules\Migration\Domain\ValueObject\MigrationExecutionContext;

interface MigrationFeatureConsumerInterface
{
    public function getConsumerId(): string;

    public function getSupportedFeatures(): array;

    public function validatePreconditions(MigrationExecutionContext $context): array;

    public function importBatch(string $feature, array $records, MigrationExecutionContext $context): BatchImportResult;

    public function rollback(MigrationExecutionContext $context): void;
}
