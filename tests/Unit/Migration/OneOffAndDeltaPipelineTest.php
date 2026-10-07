<?php

declare(strict_types=1);

namespace Tests\Unit\Migration;

use App\Modules\Migration\Application\Service\LowDowntimeDeltaPipeline;
use App\Modules\Migration\Application\Service\OneOffMigrationPipeline;
use App\Modules\Migration\Domain\Contract\MigrationFeatureConsumerInterface;
use App\Modules\Migration\Domain\Contract\MigrationIdMapRepositoryInterface;
use App\Modules\Migration\Domain\Contract\MigrationIssueRepositoryInterface;
use App\Modules\Migration\Domain\Contract\MigrationRunRepositoryInterface;
use App\Modules\Migration\Domain\Contract\MigrationSourceAdapterInterface;
use App\Modules\Migration\Domain\Contract\MigrationStepRepositoryInterface;
use App\Modules\Migration\Domain\Contract\SourceConnectionInterface;
use App\Modules\Migration\Domain\Contract\StreamReaderInterface;
use App\Modules\Migration\Domain\DTO\BatchImportResult;
use App\Modules\Migration\Domain\Model\MigrationStep;
use App\Modules\Migration\Domain\ValueObject\MigrationExecutionContext;
use PHPUnit\Framework\TestCase;

final class OneOffAndDeltaPipelineTest extends TestCase
{
    public function testOneOffPipelineExecutesStep(): void
    {
        $runRepo = $this->createMock(MigrationRunRepositoryInterface::class);
        $stepRepo = $this->createMock(MigrationStepRepositoryInterface::class);
        $idMapper = $this->createMock(MigrationIdMapRepositoryInterface::class);
        $issueRepo = $this->createMock(MigrationIssueRepositoryInterface::class);

        $consumerMock = $this->createMock(MigrationFeatureConsumerInterface::class);
        $consumerMock->method('getSupportedFeatures')->willReturn(['user']);
        $consumerMock->method('importBatch')->willReturn(BatchImportResult::success(2));

        $streamReaderMock = $this->createMock(StreamReaderInterface::class);
        $streamReaderMock->method('getTotalCount')->willReturn(2);
        $streamReaderMock->method('readBatch')->willReturn([
            'items' => [
                ['user_id' => 1, 'username' => 'User1'],
                ['user_id' => 2, 'username' => 'User2'],
            ],
            'next_cursor' => null,
        ]);

        $adapterMock = $this->createMock(MigrationSourceAdapterInterface::class);
        $adapterMock->method('createStreamReader')->willReturn($streamReaderMock);

        $sourceMock = $this->createMock(SourceConnectionInterface::class);

        $step = new MigrationStep([
            'run_uuid' => 'run-pipe-1',
            'step_key' => 'user',
            'status' => 'pending',
        ]);
        $stepRepo->method('findByRunAndKey')->willReturn($step);

        $pipeline = new OneOffMigrationPipeline(
            $runRepo,
            $stepRepo,
            $idMapper,
            $issueRepo,
            [$consumerMock]
        );

        $context = new MigrationExecutionContext('run-pipe-1', 1, 'mybb', 'one_off');
        $success = $pipeline->executeStep('run-pipe-1', 'user', $adapterMock, $sourceMock, $context);

        $this->assertTrue($success);
        $this->assertSame('completed', $step->status);
        $this->assertSame(2, $step->processed_items);
    }

    public function testLowDowntimeDeltaPipelinePasses(): void
    {
        $runRepo = $this->createMock(MigrationRunRepositoryInterface::class);
        $stepRepo = $this->createMock(MigrationStepRepositoryInterface::class);
        $idMapper = $this->createMock(MigrationIdMapRepositoryInterface::class);
        $issueRepo = $this->createMock(MigrationIssueRepositoryInterface::class);

        $consumerMock = $this->createMock(MigrationFeatureConsumerInterface::class);
        $consumerMock->method('getSupportedFeatures')->willReturn(['user', 'thread']);
        $consumerMock->method('importBatch')->willReturn(BatchImportResult::success(1));

        $streamReaderMock = $this->createMock(StreamReaderInterface::class);
        $streamReaderMock->method('getTotalCount')->willReturn(1);
        $streamReaderMock->method('readBatch')->willReturn([
            'items' => [['id' => 1]],
            'next_cursor' => null,
        ]);

        $adapterMock = $this->createMock(MigrationSourceAdapterInterface::class);
        $adapterMock->method('createStreamReader')->willReturn($streamReaderMock);

        $sourceMock = $this->createMock(SourceConnectionInterface::class);

        $stepRepo->method('findByRunAndKey')->willReturnCallback(function ($runUuid, $key) {
            return new MigrationStep([
                'run_uuid' => $runUuid,
                'step_key' => $key,
                'status' => 'pending',
            ]);
        });

        $oneOffPipeline = new OneOffMigrationPipeline(
            $runRepo,
            $stepRepo,
            $idMapper,
            $issueRepo,
            [$consumerMock]
        );

        $deltaPipeline = new LowDowntimeDeltaPipeline(
            $runRepo,
            $stepRepo,
            $idMapper,
            $issueRepo,
            $oneOffPipeline
        );

        $context = new MigrationExecutionContext('run-delta-1', 1, 'xenforo', 'low_downtime');

        $initialResult = $deltaPipeline->executeInitialPass('run-delta-1', ['user'], $adapterMock, $sourceMock, $context);
        $this->assertTrue($initialResult);

        $deltaResult = $deltaPipeline->executeDeltaPass('run-delta-1', ['user'], $adapterMock, $sourceMock, $context);
        $this->assertTrue($deltaResult);
    }
}
