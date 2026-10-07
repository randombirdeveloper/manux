<?php

declare(strict_types=1);

namespace Tests\Unit\Migration;

use App\Modules\Migration\Application\Service\RollbackService;
use App\Modules\Migration\Domain\Contract\MigrationFeatureConsumerInterface;
use App\Modules\Migration\Domain\Contract\MigrationIdMapRepositoryInterface;
use App\Modules\Migration\Domain\Contract\MigrationRunRepositoryInterface;
use App\Modules\Migration\Domain\Contract\MigrationStepRepositoryInterface;
use App\Modules\Migration\Domain\Model\MigrationRun;
use PHPUnit\Framework\TestCase;

final class RollbackServiceTest extends TestCase
{
    public function testRollbackNonExistentRunReturnsFalse(): void
    {
        $runRepo = $this->createMock(MigrationRunRepositoryInterface::class);
        $idMapper = $this->createMock(MigrationIdMapRepositoryInterface::class);
        $stepRepo = $this->createMock(MigrationStepRepositoryInterface::class);

        $runRepo->method('findByUuid')->willReturn(null);

        $service = new RollbackService($runRepo, $idMapper, $stepRepo);
        $this->assertFalse($service->rollback('non-existent-uuid'));
    }

    public function testRollbackSuccessfullyExecutes(): void
    {
        $runRepo = $this->createMock(MigrationRunRepositoryInterface::class);
        $idMapper = $this->createMock(MigrationIdMapRepositoryInterface::class);
        $stepRepo = $this->createMock(MigrationStepRepositoryInterface::class);

        $run = new MigrationRun([
            'uuid' => 'run-rb-100',
            'source_platform' => 'xenforo',
            'mode' => 'one_off',
            'status' => 'failed',
        ]);
        $runRepo->method('findByUuid')->willReturn($run);

        $consumerMock = $this->createMock(MigrationFeatureConsumerInterface::class);
        $consumerMock->expects($this->once())->method('rollback');

        $idMapper->expects($this->once())->method('deleteByRun')->with('run-rb-100');
        $stepRepo->expects($this->once())->method('deleteByRun')->with('run-rb-100');
        $runRepo->expects($this->once())->method('save')->with($this->callback(function (MigrationRun $savedRun) {
            return $savedRun->status === 'rolled_back';
        }));

        $service = new RollbackService(
            $runRepo,
            $idMapper,
            $stepRepo,
            null,
            null,
            [$consumerMock]
        );

        $result = $service->rollback('run-rb-100');
        $this->assertTrue($result);
        $this->assertSame('rolled_back', $run->status);
    }
}
