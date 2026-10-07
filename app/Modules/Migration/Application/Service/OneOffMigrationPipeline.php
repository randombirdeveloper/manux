<?php

declare(strict_types=1);

namespace App\Modules\Migration\Application\Service;

use App\Modules\Migration\Domain\Contract\MigrationFeatureConsumerInterface;
use App\Modules\Migration\Domain\Contract\MigrationIdMapRepositoryInterface;
use App\Modules\Migration\Domain\Contract\MigrationIssueRepositoryInterface;
use App\Modules\Migration\Domain\Contract\MigrationRunRepositoryInterface;
use App\Modules\Migration\Domain\Contract\MigrationSourceAdapterInterface;
use App\Modules\Migration\Domain\Contract\MigrationStepRepositoryInterface;
use App\Modules\Migration\Domain\Contract\SourceConnectionInterface;
use App\Modules\Migration\Domain\Model\MigrationStep;
use App\Modules\Migration\Domain\ValueObject\MigrationExecutionContext;

final class OneOffMigrationPipeline
{
    private const int BATCH_SIZE = 500;

    public function __construct(
        private readonly MigrationRunRepositoryInterface $runRepo,
        private readonly MigrationStepRepositoryInterface $stepRepo,
        private readonly MigrationIdMapRepositoryInterface $idMapper,
        private readonly MigrationIssueRepositoryInterface $issueRepo,
        private readonly array $consumers = []
    ) {
    }

    public function executeStep(
        string $runUuid,
        string $stepKey,
        MigrationSourceAdapterInterface $adapter,
        SourceConnectionInterface $source,
        MigrationExecutionContext $context
    ): bool {
        $step = $this->stepRepo->findByRunAndKey($runUuid, $stepKey);
        if ($step === null) {
            $step = new MigrationStep([
                'run_uuid' => $runUuid,
                'step_key' => $stepKey,
                'phase' => $context->isDeltaPass ? 'delta' : 'initial_copy',
                'status' => 'in_progress',
                'started_at' => date('Y-m-d H:i:s'),
            ]);
            $this->stepRepo->save($step);
        }

        if ($step->status === 'completed') {
            return true;
        }

        $consumer = $this->findConsumerForFeature($stepKey);
        if ($consumer === null) {
            $step->status = 'skipped';
            $step->completed_at = date('Y-m-d H:i:s');
            $this->stepRepo->save($step);
            return true;
        }

        try {
            $reader = $adapter->createStreamReader($stepKey, $source, [
                'is_delta' => $context->isDeltaPass,
            ]);

            $step->total_items = $reader->getTotalCount();
            $step->status = 'in_progress';
            $this->stepRepo->save($step);

            $cursor = $step->getCursor();
            $hasMore = true;

            while ($hasMore) {
                $batchData = $reader->readBatch(self::BATCH_SIZE, $cursor);
                $records = (array)($batchData['items'] ?? []);
                $nextCursor = $batchData['next_cursor'] ?? null;

                if (!empty($records)) {
                    $result = $consumer->importBatch($stepKey, $records, $context);
                    $step->processed_items += $result->importedCount;
                    $step->failed_items += $result->failedCount;

                    foreach ($result->issues as $issue) {
                        $this->issueRepo->recordIssue(
                            $runUuid,
                            $stepKey,
                            (string)($issue['severity'] ?? 'warning'),
                            (string)($issue['code'] ?? 'IMPORT_ISSUE'),
                            (string)($issue['message'] ?? 'Import issue'),
                            $stepKey,
                            isset($issue['source_id']) ? (string)$issue['source_id'] : null
                        );
                    }
                }

                if ($nextCursor !== null) {
                    $cursor = $nextCursor;
                    $step->setCursor($cursor);
                    $this->stepRepo->save($step);
                } else {
                    $hasMore = false;
                }
            }

            $step->status = 'completed';
            $step->completed_at = date('Y-m-d H:i:s');
            $this->stepRepo->save($step);
            return true;
        } catch (\Throwable $e) {
            $step->status = 'failed';
            $step->error_message = $e->getMessage();
            $this->stepRepo->save($step);
            $this->issueRepo->recordIssue(
                $runUuid,
                $stepKey,
                'critical',
                'STEP_EXECUTION_FAILED',
                $e->getMessage(),
                $stepKey
            );
            return false;
        }
    }

    private function findConsumerForFeature(string $feature): ?MigrationFeatureConsumerInterface
    {
        foreach ($this->consumers as $consumer) {
            if ($consumer instanceof MigrationFeatureConsumerInterface && in_array($feature, $consumer->getSupportedFeatures(), true)) {
                return $consumer;
            }
        }
        return null;
    }
}
