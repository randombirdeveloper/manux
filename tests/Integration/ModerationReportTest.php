<?php

declare(strict_types=1);

namespace Tests\Integration;


use PHPUnit\Framework\TestCase;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Moderation\ModerationEngine;
use App\Moderation\ProfanityFilter;
use App\Moderation\ReportManager;
use App\Infrastructure\Persistence\EntityReportRepository;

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
        $manager = new ReportManager(new EntityReportRepository($this->em));
        $report = $manager->submitReport(1, 'post', 10, 'Inappropriate content');
        self::assertSame('pending', $report->status);

        $pending = $manager->getPendingReports();
        self::assertCount(1, $pending);

        $resolved = $manager->resolveReport($report->id, 'resolved');
        self::assertSame('resolved', $resolved->status);
    }

    public function testProfanityFilterAndModerationEngine(): void
    {
        $this->setUp();
        $filter = new ProfanityFilter();
        $sanitized = $filter->filter("This is a fuck bad word test", 'en');
        self::assertStringNotContainsString('fuck', $sanitized);

        $engine = new ModerationEngine(['casino', 'spam'], $filter);
        $inspection = $engine->inspectText("Check out this casino website");
        self::assertTrue($inspection['is_flagged']);
    }
}
