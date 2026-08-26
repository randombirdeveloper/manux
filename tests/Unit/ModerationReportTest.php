<?php

declare(strict_types=1);

namespace Tests\Unit;


use PHPUnit\Framework\TestCase;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Moderation\ModerationEngine;
use App\Moderation\ProfanityFilter;
use App\Moderation\ReportManager;

class ModerationReportTest extends TestCase
{
    private EntityManager $em;

    public function setUp(): void
    {
        $dbPath = __DIR__ . '/../../storage/test_moderation.sqlite';
        if (file_exists($dbPath)) {
            @unlink($dbPath);
        }

        $conn = new Connection([
            'driver' => 'sqlite',
            'database' => $dbPath,
        ]);
        $this->em = new EntityManager($conn);
        $runner = new MigrationRunner($conn);
        $runner->runUp();
    }

    public function testReportManager(): void
    {
        $this->setUp();
        $manager = new ReportManager($this->em);
        $report = $manager->submitReport(1, 'post', 10, 'Inappropriate content');
        if ($report->status !== 'pending') {
            throw new \RuntimeException("Expected status pending");
        }

        $pending = $manager->getPendingReports();
        if (count($pending) !== 1) {
            throw new \RuntimeException("Expected 1 pending report");
        }

        $resolved = $manager->resolveReport($report->id, 'resolved');
        if ($resolved->status !== 'resolved') {
            throw new \RuntimeException("Expected status resolved");
        }
    }

    public function testProfanityFilterAndModerationEngine(): void
    {
        $this->setUp();
        $filter = new ProfanityFilter();
        $sanitized = $filter->filter("This is a fuck bad word test", 'en');
        if (str_contains($sanitized, 'fuck')) {
            throw new \RuntimeException("Profanity filter failed to mask 'fuck'");
        }

        $engine = new ModerationEngine(['casino', 'spam'], $filter);
        $inspection = $engine->inspectText("Check out this casino website");
        if (!$inspection['is_flagged']) {
            throw new \RuntimeException("ModerationEngine failed to flag casino keyword");
        }
    }
}
