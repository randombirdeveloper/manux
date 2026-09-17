<?php

declare(strict_types=1);

namespace Tests\Integration;

use PHPUnit\Framework\TestCase;
use App\Moderation\ModerationEngine;
use App\Moderation\ProfanityFilter;
use App\Moderation\ReportManager;
use App\Infrastructure\Persistence\EntityReportRepository;
use App\Security\AuditLogger;
use App\Security\HoneypotProtection;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Domain\Entities\Report;

class ModerationAndAuditExpandedTest extends TestCase
{
    private EntityManager $em;

    public function setUp(): void
    {
        $conn = new Connection([
            'driver' => 'sqlite',
            'database' => ':memory:',
        ]);
        $this->em = new EntityManager($conn);
        $runner = new MigrationRunner($conn);
        $runner->runUp();
    }

    public function testProfanityFilterMasking(): void
    {
        $filter = new ProfanityFilter(['badword', 'spamming']);
        $cleaned = $filter->filter('This is badword content with spamming text.');
        $this->assertTrue(str_contains($cleaned, '***'), 'Profanity filter should mask bad words with asterisks');
        $this->assertTrue(!str_contains($cleaned, 'badword'), 'Raw badword should be removed');
    }

    public function testModerationEngineSpamDetection(): void
    {
        $engine = new ModerationEngine(['spam', 'phishing']);
        $res = $engine->inspectText('Buy cheap pills now! http://spam.biz');
        $this->assertTrue($res['is_flagged'] === true, 'Spam content should be flagged');

        $cleanRes = $engine->inspectText('How do I implement Hexagonal Architecture in PHP?');
        $this->assertTrue($cleanRes['is_flagged'] === false, 'Clean technical query should not be flagged');
    }

    public function testHoneypotInputValidation(): void
    {
        $hp = new HoneypotProtection('my_name_field', '_form_time', 2);
        $invalid = $hp->isSpam(['my_name_field' => 'bot_input_data']);
        $this->assertTrue($invalid === true, 'Honeypot with filled hidden field should fail validation');

        $valid = $hp->isSpam(['my_name_field' => '']);
        $this->assertTrue($valid === false, 'Honeypot with empty hidden field should pass validation');
    }

    public function testReportManagerCreationAndResolution(): void
    {
        $this->setUp();

        $mgr = new ReportManager(new EntityReportRepository($this->em));
        $report = $mgr->submitReport(1, 'post', 42, 'Inappropriate language');
        $this->assertTrue($report->id > 0, 'Created report ID should be positive integer');
        $this->assertTrue($report->getStatus()->toLegacyString() === 'pending', 'New report status should be pending');

        $mgr->resolveReport($report->id, 'dismissed');
        $updatedReport = $this->em->find(Report::class, $report->id);
        $this->assertTrue($updatedReport->getStatus()->toLegacyString() === 'dismissed', 'Resolved report status match');
    }

    public function testAuditLoggerRecord(): void
    {
        $logger = new AuditLogger();
        $logger->log('user.banned', 99, ['reason' => 'Repeated spam']);
        $this->assertTrue(true, 'AuditLogger log method executed cleanly');
    }
}
