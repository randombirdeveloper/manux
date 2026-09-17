<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Application\Services\ForumLayoutSettingsService;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Domain\Entities\ForumLayoutRevision;
use App\Domain\ValueObjects\ForumLayoutMode;
use App\Infrastructure\Persistence\PdoForumLayoutRevisionRepository;
use App\Infrastructure\Persistence\PdoForumLayoutSettingsRepository;
use PHPUnit\Framework\TestCase;

final class ForumLayoutRevisionTest extends TestCase
{
    private Connection $connection;
    private EntityManager $entityManager;
    private PdoForumLayoutRevisionRepository $revisionRepository;
    private PdoForumLayoutSettingsRepository $layoutRepository;

    protected function setUp(): void
    {
        parent::setUp();
        $this->connection = new Connection(['driver' => 'sqlite', 'database' => ':memory:']);
        $runner = new MigrationRunner($this->connection);
        $runner->runUp();
        $this->entityManager = new EntityManager($this->connection);
        $this->revisionRepository = new PdoForumLayoutRevisionRepository($this->entityManager);
        $this->layoutRepository = new PdoForumLayoutSettingsRepository(
            $this->entityManager,
            null,
            $this->revisionRepository
        );
    }

    public function testDirectRevisionRecordingAndRetrieval(): void
    {
        $revision = $this->revisionRepository->record(
            'default',
            'tenant_1',
            ForumLayoutMode::Sidebar,
            1,
            42,
            'Initial switch to sidebar'
        );

        $this->assertInstanceOf(ForumLayoutRevision::class, $revision);
        $this->assertNotNull($revision->id);
        $this->assertSame('tenant_1', $revision->tenant_id);
        $this->assertSame('default', $revision->theme_name);
        $this->assertSame('sidebar', $revision->mode);
        $this->assertSame(1, $revision->version);
        $this->assertSame(42, $revision->author_id);
        $this->assertSame('Initial switch to sidebar', $revision->note);

        $revisions = $this->revisionRepository->getRevisions('default', 'tenant_1');
        $this->assertCount(1, $revisions);
        $this->assertSame($revision->id, $revisions[0]->id);

        $fetched = $this->revisionRepository->getRevision((int)$revision->id);
        $this->assertNotNull($fetched);
        $this->assertSame($revision->id, $fetched->id);
        $this->assertSame('sidebar', $fetched->mode);
    }

    public function testRevisionAutoRecordedOnLayoutSave(): void
    {
        $service = new ForumLayoutSettingsService($this->layoutRepository);

        $service->saveMode('default', 'tenant_corp', ForumLayoutMode::Sidebar, 1);

        $revisions = $this->revisionRepository->getRevisions('default', 'tenant_corp');
        $this->assertCount(1, $revisions);
        $this->assertSame('sidebar', $revisions[0]->mode);
        $this->assertSame(1, $revisions[0]->version);

        $service->saveMode('default', 'tenant_corp', ForumLayoutMode::Classic, 1);

        $revisionsAfterUpdate = $this->revisionRepository->getRevisions('default', 'tenant_corp');
        $this->assertCount(2, $revisionsAfterUpdate);
        $this->assertSame('classic', $revisionsAfterUpdate[0]->mode);
        $this->assertSame(2, $revisionsAfterUpdate[0]->version);
        $this->assertSame('sidebar', $revisionsAfterUpdate[1]->mode);
        $this->assertSame(1, $revisionsAfterUpdate[1]->version);
    }

    public function testRevisionIsolationBetweenTenants(): void
    {
        $this->revisionRepository->record('default', 'tenant_a', ForumLayoutMode::Sidebar, 1);
        $this->revisionRepository->record('default', 'tenant_b', ForumLayoutMode::Classic, 1);

        $revisionsA = $this->revisionRepository->getRevisions('default', 'tenant_a');
        $revisionsB = $this->revisionRepository->getRevisions('default', 'tenant_b');

        $this->assertCount(1, $revisionsA);
        $this->assertCount(1, $revisionsB);
        $this->assertSame('sidebar', $revisionsA[0]->mode);
        $this->assertSame('classic', $revisionsB[0]->mode);
    }

    public function testGetRevisionReturnsNullForNonExistentId(): void
    {
        $result = $this->revisionRepository->getRevision(99999);
        $this->assertNull($result);
    }
}
