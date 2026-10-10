<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Core\FileLoader;
use App\Core\Path;
use App\Database\Connection;
use App\Moderation\Services\QuarantineService;
use PHPUnit\Framework\TestCase;

final class QuarantineServiceIntegrationTest extends TestCase
{
    private Connection $connection;
    private QuarantineService $quarantineService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->connection = new Connection();
        $pdo = $this->connection->getPdo();

        $migration = FileLoader::load(Path::base('database/migrations/133_create_explainable_moderation_tables.php'));
        $migration->up($pdo);

        $pdo->exec("DELETE FROM moderation_quarantine WHERE tenant_id = 'default'");
        $pdo->exec("DELETE FROM moderation_verdicts WHERE tenant_id = 'default'");

        $repo = new \App\Infrastructure\Persistence\DatabaseModerationRepository($this->connection);
        $this->quarantineService = new QuarantineService($repo);

    }

    public function testQuarantineAndFeedbackLifecycle(): void
    {
        $pdo = $this->connection->getPdo();
        $pdo->exec("INSERT INTO moderation_verdicts (tenant_id, content_type, content_id, user_id, verdict, confidence_score, matched_rules, action_taken) VALUES ('default', 'post', 101, 5, 'quarantined', 85.0, '[]', 'quarantine')");
        $verdictId = (int)$pdo->lastInsertId();

        $quarantineId = $this->quarantineService->quarantineContent($verdictId, 'post', 101, 'Suspicious content text', 'default');
        self::assertGreaterThan(0, $quarantineId);

        $pending = $this->quarantineService->getPendingQuarantine('default');
        self::assertCount(1, $pending);
        self::assertSame(101, (int)$pending[0]['content_id']);

        $resolved = $this->quarantineService->resolveQuarantine($quarantineId, 'released', 1, 'default');
        self::assertTrue($resolved);

        $feedbackSaved = $this->quarantineService->recordFeedback($verdictId, 'false_positive', 'Anime character name mistaken for word', 1, 'default');
        self::assertTrue($feedbackSaved);
    }

    public function testSoftIsolationVisibilityRules(): void
    {
        $pdo = $this->connection->getPdo();
        $pdo->exec("INSERT INTO moderation_verdicts (tenant_id, content_type, content_id, user_id, verdict, confidence_score, matched_rules, action_taken) VALUES ('default', 'post', 202, 10, 'quarantined', 90.0, '[]', 'quarantine')");
        $verdictId = (int)$pdo->lastInsertId();

        $this->quarantineService->quarantineContent($verdictId, 'post', 202, 'Toxic content', 'default');

        self::assertTrue($this->quarantineService->isContentQuarantined('post', 202, 'default'));
        self::assertFalse($this->quarantineService->isContentQuarantined('post', 999, 'default'));

        self::assertTrue($this->quarantineService->canUserViewContent('post', 202, 10, 10, false, 'default'));
        self::assertTrue($this->quarantineService->canUserViewContent('post', 202, 10, 99, true, 'default'));
        self::assertFalse($this->quarantineService->canUserViewContent('post', 202, 10, 99, false, 'default'));
        self::assertFalse($this->quarantineService->canUserViewContent('post', 202, 10, 0, false, 'default'));
    }
}
