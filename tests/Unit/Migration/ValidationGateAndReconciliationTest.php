<?php

declare(strict_types=1);

namespace Tests\Unit\Migration;

use App\Modules\Migration\Application\Service\ValidationGateService;
use App\Modules\Migration\Domain\Contract\MigrationArtifactRepositoryInterface;
use App\Modules\Migration\Domain\Contract\MigrationIdMapRepositoryInterface;
use App\Modules\Migration\Domain\Contract\MigrationIssueRepositoryInterface;
use App\Modules\Migration\Domain\Contract\MigrationRunRepositoryInterface;
use App\Modules\Migration\Domain\Model\MigrationArtifact;
use App\Modules\Migration\Domain\Model\MigrationRun;
use PHPUnit\Framework\TestCase;

final class ValidationGateAndReconciliationTest extends TestCase
{
    public function testValidateRunSuccess(): void
    {
        $runRepo = $this->createMock(MigrationRunRepositoryInterface::class);
        $idMapper = $this->createMock(MigrationIdMapRepositoryInterface::class);
        $issueRepo = $this->createMock(MigrationIssueRepositoryInterface::class);
        $artifactRepo = $this->createMock(MigrationArtifactRepositoryInterface::class);

        $run = new MigrationRun([
            'uuid' => 'run-val-100',
            'source_platform' => 'xenforo',
            'status' => 'validating',
        ]);
        $runRepo->method('findByUuid')->willReturn($run);

        $idMapper->method('countByEntityType')->willReturnCallback(fn ($runUuid, $type) => match ($type) {
            'user' => 150,
            'thread' => 500,
            'post' => 3200,
            default => 0,
        });

        $issueRepo->method('countCritical')->willReturn(0);
        $issueRepo->method('countWarnings')->willReturn(2);

        $service = new ValidationGateService($runRepo, $idMapper, $issueRepo, $artifactRepo);
        $report = $service->validateRun('run-val-100', [
            'user' => 150,
            'thread' => 500,
            'post' => 3200,
        ]);

        $this->assertTrue($report->passed);
        $this->assertSame(0, $report->criticalIssueCount);
        $this->assertSame(2, $report->warningCount);
        $this->assertTrue($report->entityCounts['user']['match']);
        $this->assertSame(150, $report->entityCounts['user']['actual']);
        $this->assertTrue($report->integrityChecks['count_match_user']);
    }

    public function testValidateRunDiscrepancyFails(): void
    {
        $runRepo = $this->createMock(MigrationRunRepositoryInterface::class);
        $idMapper = $this->createMock(MigrationIdMapRepositoryInterface::class);
        $issueRepo = $this->createMock(MigrationIssueRepositoryInterface::class);

        $run = new MigrationRun(['uuid' => 'run-val-200', 'source_platform' => 'mybb']);
        $runRepo->method('findByUuid')->willReturn($run);

        $idMapper->method('countByEntityType')->willReturnCallback(fn ($runUuid, $type) => match ($type) {
            'user' => 90,
            default => 0,
        });

        $issueRepo->method('countCritical')->willReturn(1);
        $issueRepo->method('countWarnings')->willReturn(0);

        $service = new ValidationGateService($runRepo, $idMapper, $issueRepo);
        $report = $service->validateRun('run-val-200', [
            'user' => 100,
        ]);

        $this->assertFalse($report->passed);
        $this->assertSame(1, $report->criticalIssueCount);
        $this->assertFalse($report->entityCounts['user']['match']);
        $this->assertFalse($report->integrityChecks['count_match_user']);
    }

    public function testCheckCutoverReadinessWithVerifiedBackup(): void
    {
        $runRepo = $this->createMock(MigrationRunRepositoryInterface::class);
        $idMapper = $this->createMock(MigrationIdMapRepositoryInterface::class);
        $issueRepo = $this->createMock(MigrationIssueRepositoryInterface::class);
        $artifactRepo = $this->createMock(MigrationArtifactRepositoryInterface::class);

        $run = new MigrationRun(['uuid' => 'run-val-300', 'source_platform' => 'vbulletin34']);
        $runRepo->method('findByUuid')->willReturn($run);

        $artifact = new MigrationArtifact();
        $artifact->run_uuid = 'run-val-300';
        $artifact->artifact_type = 'pre_migration_backup';
        $artifact->file_path = __FILE__;

        $artifactRepo->method('findByRunAndType')->willReturn($artifact);
        $issueRepo->method('countCritical')->willReturn(0);
        $issueRepo->method('countWarnings')->willReturn(0);

        $service = new ValidationGateService($runRepo, $idMapper, $issueRepo, $artifactRepo);
        $readiness = $service->checkCutoverReadiness('run-val-300');

        $this->assertTrue($readiness->ready);
        $this->assertEmpty($readiness->blockers);
    }
}
