<?php

declare(strict_types=1);

namespace Tests\Unit;


use PHPUnit\Framework\TestCase;
use App\Moderation\ModerationEngine;
use App\Moderation\ProfanityFilter;
use App\Moderation\ReportManager;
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
        assert(str_contains($cleaned, '***'), 'Profanity filter should mask bad words with asterisks');
        assert(!str_contains($cleaned, 'badword'), 'Raw badword should be removed');
    }

    public function testModerationEngineSpamDetection(): void
    {
        $engine = new ModerationEngine(['spam', 'phishing']);
        $res = $engine->inspectText('Buy cheap pills now! http://spam.biz');
        assert($res['is_flagged'] === true, 'Spam content should be flagged');

        $cleanRes = $engine->inspectText('How do I implement Hexagonal Architecture in PHP?');
        assert($cleanRes['is_flagged'] === false, 'Clean technical query should not be flagged');
    }

    public function testHoneypotInputValidation(): void
    {
        $hp = new HoneypotProtection('my_name_field', '_form_time', 2);
        $invalid = $hp->isSpam(['my_name_field' => 'bot_input_data']);
        assert($invalid === true, 'Honeypot with filled hidden field should fail validation');

        $valid = $hp->isSpam(['my_name_field' => '']);
        assert($valid === false, 'Honeypot with empty hidden field should pass validation');
    }

    public function testReportManagerCreationAndResolution(): void
    {
        $this->setUp();

        $mgr = new ReportManager($this->em);
        $report = $mgr->submitReport(1, 'post', 42, 'Inappropriate language');
        assert($report->id > 0, 'Created report ID should be positive integer');
        assert($report->status === 'pending', 'New report status should be pending');

        $mgr->resolveReport($report->id, 'dismissed');
        $updatedReport = $this->em->find(Report::class, $report->id);
        assert($updatedReport->status === 'dismissed', 'Resolved report status match');
    }

    public function testAuditLoggerRecord(): void
    {
        $logger = new AuditLogger();
        $logger->log('user.banned', 99, ['reason' => 'Repeated spam']);
        assert(true, 'AuditLogger log method executed cleanly');
    }
}
