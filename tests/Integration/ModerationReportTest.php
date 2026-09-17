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

    private ?string $dbPath = null;
    private ?Connection $conn = null;

    public function setUp(): void
    {
        $this->dbPath = sys_get_temp_dir() . '/test_mod_' . bin2hex(random_bytes(6)) . '.sqlite';
        $this->conn = new Connection([
            'driver' => 'sqlite',
            'database' => $this->dbPath,
        ]);
        $this->em = new EntityManager($this->conn);
        $runner = new MigrationRunner($this->conn);
        $runner->runUp();
    }

    protected function tearDown(): void
    {
        $this->conn = null;
        gc_collect_cycles();
        if (isset($this->dbPath) && is_file($this->dbPath)) {
            @unlink($this->dbPath);
        }
    }

    public function testReportManager(): void
    {
        $manager = new ReportManager(new EntityReportRepository($this->em));
        $report = $manager->submitReport(1, 'post', 10, 'Inappropriate content');
        self::assertSame('pending', $report->getStatus()->toLegacyString());

        $pending = $manager->getPendingReports();
        self::assertCount(1, $pending);

        $resolved = $manager->resolveReport($report->id, 'resolved');
        self::assertSame('resolved', $resolved->getStatus()->toLegacyString());
    }

    public function testProfanityFilterAndModerationEngine(): void
    {
        $filter = new ProfanityFilter();
        $sanitized = $filter->filter("This is a fuck bad word test", 'en');
        self::assertStringNotContainsString('fuck', $sanitized);

        $engine = new ModerationEngine(['casino', 'spam'], $filter);
        $inspection = $engine->inspectText("Check out this casino website");
        self::assertTrue($inspection['is_flagged']);
    }
}
