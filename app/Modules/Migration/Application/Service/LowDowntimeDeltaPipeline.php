<?php

declare(strict_types=1);

namespace App\Modules\Migration\Application\Service;

use App\Modules\Migration\Domain\Contract\MigrationIdMapRepositoryInterface;
use App\Modules\Migration\Domain\Contract\MigrationIssueRepositoryInterface;
use App\Modules\Migration\Domain\Contract\MigrationRunRepositoryInterface;
use App\Modules\Migration\Domain\Contract\MigrationSourceAdapterInterface;
use App\Modules\Migration\Domain\Contract\MigrationStepRepositoryInterface;
use App\Modules\Migration\Domain\Contract\SourceConnectionInterface;
use App\Modules\Migration\Domain\ValueObject\MigrationExecutionContext;

final class LowDowntimeDeltaPipeline
{
    public function __construct(
        private readonly MigrationRunRepositoryInterface $runRepo,
        private readonly MigrationStepRepositoryInterface $stepRepo,
        private readonly MigrationIdMapRepositoryInterface $idMapper,
        private readonly MigrationIssueRepositoryInterface $issueRepo,
        private readonly OneOffMigrationPipeline $pipeline
    ) {
    }

    public function executeInitialPass(
        string $runUuid,
        array $steps,
        MigrationSourceAdapterInterface $adapter,
        SourceConnectionInterface $source,
        MigrationExecutionContext $context
    ): bool {
        foreach ($steps as $stepKey) {
            $success = $this->pipeline->executeStep($runUuid, $stepKey, $adapter, $source, $context);
            if (!$success) {
                return false;
            }
        }
        return true;
    }

    public function executeDeltaPass(
        string $runUuid,
        array $steps,
        MigrationSourceAdapterInterface $adapter,
        SourceConnectionInterface $source,
        MigrationExecutionContext $context
    ): bool {
        $deltaContext = new MigrationExecutionContext(
            $context->runUuid,
            $context->tenantId,
            $context->sourcePlatform,
            $context->mode,
            true,
            2,
            $context->targetOptions,
            $context->attachmentsDir,
            $context->avatarsDir,
            $context->scratchPrefix,
            $context->dryRun
        );

        foreach ($steps as $stepKey) {
            $success = $this->pipeline->executeStep($runUuid, $stepKey, $adapter, $source, $deltaContext);
            if (!$success) {
                return false;
            }
        }

        return true;
    }
}
