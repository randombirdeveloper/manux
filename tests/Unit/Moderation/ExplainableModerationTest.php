<?php

declare(strict_types=1);

namespace Tests\Unit\Moderation;

use App\Moderation\Adapters\RuleBasedModeratorAdapter;
use App\Moderation\Services\DataMasker;
use PHPUnit\Framework\TestCase;

final class ExplainableModerationTest extends TestCase
{
    private RuleBasedModeratorAdapter $adapter;

    protected function setUp(): void
    {
        parent::setUp();
        $this->adapter = new RuleBasedModeratorAdapter();
    }

    public function testDataMaskerMasksPiiPatterns(): void
    {
        $input = 'My email is john.doe@example.com and phone is 555-123-4567, card 4532 1234 5678 8888, tc 12345678901.';
        $masked = DataMasker::maskPii($input);

        self::assertStringNotContainsString('john.doe@example.com', $masked);
        self::assertStringContainsString('j***@example.com', $masked);
        self::assertStringNotContainsString('555-123-4567', $masked);
        self::assertStringNotContainsString('4532 1234 5678 8888', $masked);
        self::assertStringNotContainsString('12345678901', $masked);
    }

    public function testRuleBasedModeratorEnglishCleanAndToxic(): void
    {
        $cleanVerdict = $this->adapter->moderate('This anime has amazing animation and wonderful soundtrack!', 'en');
        self::assertTrue($cleanVerdict->isApproved());
        self::assertSame('allow', $cleanVerdict->getSuggestedAction());
        self::assertEmpty($cleanVerdict->getMatchedRules());

        $toxicVerdict = $this->adapter->moderate('You are a complete idiot and moron', 'en');
        self::assertTrue($toxicVerdict->isQuarantined() || $toxicVerdict->isFlagged() || $toxicVerdict->isRejected());
        self::assertNotEmpty($toxicVerdict->getMatchedRules());
        self::assertGreaterThan(50.0, $toxicVerdict->getToxicityScore());
    }

    public function testRuleBasedModeratorTurkishAndLeetspeak(): void
    {
        $turkishSpam = $this->adapter->moderate('En güvenilir casino sitesi hemen kazan', 'tr');
        self::assertGreaterThan(40.0, $turkishSpam->getSpamScore());
        self::assertNotEmpty($turkishSpam->getMatchedRules());

        $leetspeak = $this->adapter->moderate('f.u.c.k you 1d10t', 'en');
        self::assertNotEmpty($leetspeak->getMatchedRules());
    }

    public function testRuleBasedModeratorGerman(): void
    {
        $germanVerdict = $this->adapter->moderate('Du bist ein dummer arschloch und betrug', 'de');
        self::assertGreaterThan(50.0, $germanVerdict->getToxicityScore());
        self::assertNotEmpty($germanVerdict->getMatchedRules());
    }
}
