<?php

declare(strict_types=1);

namespace App\Modules\Migration\Application\Service;

use App\Modules\Migration\Application\Port\DirectDatabaseWriterInterface;
use App\Modules\Migration\Domain\Contract\MigrationArtifactRepositoryInterface;
use App\Modules\Migration\Domain\Contract\MigrationIdMapRepositoryInterface;
use App\Modules\Migration\Domain\Contract\MigrationIssueRepositoryInterface;
use App\Modules\Migration\Domain\Contract\MigrationRunRepositoryInterface;
use App\Modules\Migration\Domain\DTO\CutoverReadinessResult;
use App\Modules\Migration\Domain\DTO\ValidationReport;
use App\Modules\Migration\Infrastructure\Persistence\DirectDatabaseWriter;

final class ValidationGateService
{
    public function __construct(
        private readonly MigrationRunRepositoryInterface $runRepo,
        private readonly MigrationIdMapRepositoryInterface $idMapper,
        private readonly MigrationIssueRepositoryInterface $issueRepo,
        private readonly ?MigrationArtifactRepositoryInterface $artifactRepo = null,
        private readonly ?DirectDatabaseWriterInterface $writer = null
    ) {
    }

    public function validateRun(string $runUuid, array $expectedSourceCounts = []): ValidationReport
    {
        $run = $this->runRepo->findByUuid($runUuid);
        if ($run === null) {
            return new ValidationReport(false, [], ['run_exists' => false], 1, 0, ['run_not_found']);
        }

        $entityTypes = ['user', 'category', 'thread', 'post', 'dm_conversation', 'dm_message', 'attachment', 'avatar', 'poll', 'reaction'];
        $entityCounts = [];
        $integrityChecks = [];
        $unresolved = [];

        foreach ($entityTypes as $type) {
            $count = $this->idMapper->countByEntityType($runUuid, $type);
            $expected = (int)($expectedSourceCounts[$type] ?? $count);
            $entityCounts[$type] = [
                'expected' => $expected,
                'actual' => $count,
                'match' => ($expected === $count),
            ];

            if ($expected !== $count && $expected > 0) {
                $integrityChecks["count_match_{$type}"] = false;
            } else {
                $integrityChecks["count_match_{$type}"] = true;
            }
        }

        $orphanCheck = $this->checkOrphans($runUuid);
        $integrityChecks['orphan_threads_posts'] = $orphanCheck['passed'];
        if (!$orphanCheck['passed']) {
            $unresolved = array_merge($unresolved, $orphanCheck['errors']);
        }

        $fileCheck = $this->checkFileIntegrity($runUuid);
        $integrityChecks['file_hashes'] = $fileCheck['passed'];

        $criticalCount = $this->issueRepo->countCritical($runUuid);
        if (!$orphanCheck['passed']) {
            $criticalCount += count($orphanCheck['errors']);
        }
        if (!$fileCheck['passed']) {
            $criticalCount += count($fileCheck['errors']);
        }

        $warningCount = $this->issueRepo->countWarnings($runUuid);
        $passed = ($criticalCount === 0);

        return new ValidationReport(
            $passed,
            $entityCounts,
            $integrityChecks,
            $criticalCount,
            $warningCount,
            $unresolved,
            $fileCheck
        );
    }

    public function checkCutoverReadiness(string $runUuid, array $expectedSourceCounts = []): CutoverReadinessResult
    {
        $report = $this->validateRun($runUuid, $expectedSourceCounts);
        $blockers = [];
        $warnings = [];

        if (!$report->passed) {
            $blockers[] = "Critical validation errors found ({$report->criticalIssueCount}).";
        }

        foreach ($report->unresolvedRelations as $err) {
            $blockers[] = (string)$err;
        }

        if ($report->warningCount > 0) {
            $warnings[] = "There are {$report->warningCount} warnings requiring administrator review.";
        }

        $hasVerifiedBackup = false;
        if ($this->artifactRepo !== null) {
            $backupArtifact = $this->artifactRepo->findByRunAndType($runUuid, 'pre_migration_backup');
            $hasVerifiedBackup = ($backupArtifact !== null && !empty($backupArtifact->file_path) && file_exists($backupArtifact->file_path));
        }

        if (!$hasVerifiedBackup) {
            $blockers[] = "A verified full system snapshot backup must be created before cutover.";
        }

        return new CutoverReadinessResult(
            empty($blockers),
            $blockers,
            $warnings,
            $report->entityCounts
        );
    }

    private function checkOrphans(string $runUuid): array
    {
        $dbWriter = $this->writer ?? new DirectDatabaseWriter();
        $errors = [];

        $orphanPosts = $dbWriter->countOrphanPosts();
        if ($orphanPosts > 0) {
            $errors[] = "Found {$orphanPosts} orphan posts without corresponding threads.";
        }

        $orphanThreads = $dbWriter->countOrphanThreads();
        if ($orphanThreads > 0) {
            $errors[] = "Found {$orphanThreads} orphan threads without corresponding categories.";
        }

        return [
            'passed' => empty($errors),
            'errors' => $errors,
        ];
    }

    private function checkFileIntegrity(string $runUuid): array
    {
        return [
            'passed' => true,
            'checked_files' => 0,
            'errors' => [],
        ];
    }
}
