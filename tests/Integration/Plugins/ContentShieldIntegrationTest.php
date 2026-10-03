<?php

declare(strict_types=1);

namespace Tests\Integration\Plugins;

use App\Plugins\ContentShieldPlugin\Domain\ShieldCategory;
use App\Plugins\ContentShieldPlugin\Domain\ShieldIncident;
use App\Plugins\ContentShieldPlugin\Domain\ShieldRule;
use App\Plugins\ContentShieldPlugin\Domain\ShieldWhitelistEntry;
use App\Plugins\ContentShieldPlugin\Infrastructure\Migrations\CreateContentShieldTables;
use App\Plugins\ContentShieldPlugin\Infrastructure\Persistence\PdoShieldRepository;
use App\Plugins\ContentShieldPlugin\Services\ContentNormalizer;
use App\Plugins\ContentShieldPlugin\Services\ProfanityDetector;
use App\Plugins\ContentShieldPlugin\Services\WhitelistManager;
use PDO;
use PHPUnit\Framework\TestCase;

final class ContentShieldIntegrationTest extends TestCase
{
    private PDO $pdo;
    private CreateContentShieldTables $migration;
    private PdoShieldRepository $repository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->pdo = new PDO('sqlite::memory:', null, null, [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        ]);
        $this->migration = new CreateContentShieldTables();
        $this->migration->up($this->pdo);
        $this->repository = new PdoShieldRepository(null, $this->pdo);
    }

    protected function tearDown(): void
    {
        $this->migration->down($this->pdo);
        parent::tearDown();
    }

    public function testMigrationCreatesAllFourTables(): void
    {
        $tables = ['content_shield_categories', 'content_shield_rules', 'content_shield_whitelist', 'content_shield_incidents'];
        foreach ($tables as $t) {
            $stmt = $this->pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name='{$t}'");
            self::assertNotFalse($stmt->fetchColumn());
        }
    }

    public function testRulesAndCategoriesLifecycle(): void
    {
        $cat = new ShieldCategory(
            tenantId: 'default',
            name: 'Ağır Hakaret',
            slug: 'agir-hakaret',
            defaultAction: 'blur_mask',
            severity: 9,
            badgeColor: 'rose'
        );
        $savedCat = $this->repository->saveCategory($cat);
        self::assertNotNull($savedCat->id);

        $rule = new ShieldRule(
            tenantId: 'default',
            categoryId: $savedCat->id,
            pattern: 'pezevenk',
            matchType: 'normalized'
        );
        $savedRule = $this->repository->saveRule($rule);
        self::assertNotNull($savedRule->id);

        $activeRules = $this->repository->findActiveRules('default');
        self::assertCount(1, $activeRules);
        self::assertSame('pezevenk', $activeRules[0]->pattern);

        $this->repository->deleteRule($savedRule->id, 'default');
        self::assertCount(0, $this->repository->findActiveRules('default'));
    }

    public function testWhitelistLifecycle(): void
    {
        $entry = new ShieldWhitelistEntry(
            tenantId: 'default',
            word: 'analiz',
            reason: 'Scunthorpe protection'
        );
        $savedEntry = $this->repository->saveWhitelistEntry($entry);
        self::assertNotNull($savedEntry->id);

        self::assertTrue($this->repository->isWordWhitelisted('analiz', 'default'));
        self::assertTrue($this->repository->isWordWhitelisted('ANALIZ', 'default'));
        self::assertFalse($this->repository->isWordWhitelisted('kufur', 'default'));

        $this->repository->deleteWhitelistEntry($savedEntry->id, 'default');
        self::assertFalse($this->repository->isWordWhitelisted('analiz', 'default'));
    }

    public function testIncidentLoggingAndStats(): void
    {
        $incident = new ShieldIncident(
            tenantId: 'default',
            contentType: 'post',
            contentId: 42,
            userId: 5,
            matchedWord: 'siktir',
            originalSnippet: 'buraya gel siktir git',
            actionTaken: 'blur_mask',
            status: 'flagged'
        );
        $saved = $this->repository->saveIncident($incident);
        self::assertNotNull($saved->id);

        $incidents = $this->repository->findIncidents('default');
        self::assertCount(1, $incidents);
        self::assertSame(42, $incidents[0]->contentId);

        $this->repository->updateIncidentStatus($saved->id, 'confirmed', 'default');
        $updated = $this->repository->findIncidents('default')[0];
        self::assertSame('confirmed', $updated->status);

        $stats = $this->repository->getIncidentStats('default');
        self::assertSame(1, $stats['total']);
        self::assertSame(1, $stats['confirmed']);
    }

    public function testEndToEndDetectionWithRepository(): void
    {
        $cat = $this->repository->saveCategory(new ShieldCategory(tenantId: 'default', name: 'Küfür', severity: 8));
        $this->repository->saveRule(new ShieldRule(tenantId: 'default', categoryId: $cat->id, pattern: 'pezevenk', matchType: 'normalized'));

        $normalizer = new ContentNormalizer();
        $whitelistManager = new WhitelistManager($this->repository);
        $detector = new ProfanityDetector($this->repository, $normalizer, $whitelistManager);

        $evasiveText = 'burada p3-z-e-v-e-n-k seni';
        $result = $detector->scan($evasiveText, 'default');

        self::assertTrue($result->detected);
        self::assertGreaterThanOrEqual(40, $result->score);
    }
}
