<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Exceptions\HttpException;
use App\Modules\Experience\Application\Service\DesignDraftService;
use App\Modules\Experience\Application\Service\DesignPublishService;
use App\Modules\Experience\Application\Service\DesignRollbackService;
use App\Modules\Experience\Domain\Model\LayoutDocumentV3;
use App\View\Components\ComponentRegistry;
use App\View\Shell\ForumShellPresets;
use PHPUnit\Framework\TestCase;
use RuntimeException;

class ForumDesignLiveDesignerTest extends TestCase
{
    private Connection $connection;
    private EntityManager $em;
    private DesignDraftService $draftService;
    private DesignPublishService $publishService;
    private DesignRollbackService $rollbackService;

    protected function setUp(): void
    {
        $this->connection = new Connection(['driver' => 'sqlite', 'database' => ':memory:']);
        (new MigrationRunner($this->connection))->runUp();
        $this->em = new EntityManager($this->connection);

        $now = date('Y-m-d H:i:s');
        $this->em->tableUpsert('roles', ['id' => 1, 'name' => 'admin', 'slug' => 'admin', 'created_at' => $now, 'updated_at' => $now], ['id']);
        $this->em->tableUpsert('users', ['id' => 1, 'username' => 'admin', 'email' => 'admin@example.com', 'password_hash' => 'hash', 'role_id' => 1, 'created_at' => $now, 'updated_at' => $now], ['id']);

        $this->draftService = new DesignDraftService($this->em);
        $this->publishService = new DesignPublishService($this->em, $this->draftService);
        $this->rollbackService = new DesignRollbackService($this->em, $this->draftService);
    }

    public function testLayoutDocumentV3ValidationAndTreeManipulation(): void
    {
        $preset = ForumShellPresets::getClassicPreset('default');
        $array = $preset->toArray();

        $validation = LayoutDocumentV3::validate($array);
        self::assertTrue($validation['valid'], 'Classic preset must be valid v3 schema');

        $doc = LayoutDocumentV3::fromArray($array);
        self::assertSame(3, $doc->schemaVersion);

        
        $header = $doc->findNode('shell-header');
        self::assertNotNull($header);
        self::assertSame('container', $header['type']);

        
        $moved = $doc->moveNode('hdr-search', 'shell-topbar', 0);
        self::assertTrue($moved);

        
        $removed = $doc->removeNode('hdr-user');
        self::assertTrue($removed);
        self::assertNull($doc->findNode('hdr-user'));
    }

    public function testDraftLifecycleAndConcurrencyConflict(): void
    {
        $draft = $this->draftService->getOrCreateDraft('default', 'default', 1);
        self::assertNotNull($draft['id']);
        self::assertSame(1, $draft['draft_version']);

        $doc = ForumShellPresets::getClassicPreset('default')->toArray();

        
        $updated = $this->draftService->saveDraft((int)$draft['id'], 1, [
            'documents' => ['shell' => $doc],
        ], 1);
        self::assertSame(2, $updated['draft_version']);

        
        $this->expectException(RuntimeException::class);
        $this->expectExceptionCode(409);
        $this->draftService->saveDraft((int)$draft['id'], 1, [
            'documents' => ['shell' => $doc],
        ], 1);
    }

    public function testAtomicPublishingAndManifestCreation(): void
    {
        $draft = $this->draftService->getOrCreateDraft('default', 'default', 1);
        $draftId = (int)$draft['id'];

        $result = $this->publishService->publish($draftId, 1, 'test_key_1', 'Initial publish');

        self::assertArrayHasKey('release_id', $result);
        self::assertArrayHasKey('release_version', $result);
        self::assertSame(2, $result['release_version']);
        self::assertArrayHasKey('manifest', $result);

        
        $dup = $this->publishService->publish($draftId, 1, 'test_key_1', 'Duplicate call');
        self::assertTrue($dup['is_duplicate']);
        self::assertSame($result['release_id'], $dup['release_id']);
    }

    public function testPublishConflictWhenBaseVersionIsOutdated(): void
    {
        $draft = $this->draftService->getOrCreateDraft('default', 'default', 1);
        $draftId = (int)$draft['id'];

        
        $this->publishService->publish($draftId, 1, null, 'First release');

        
        $pdo = $this->em->getConnection()->getPdo();
        $upd = $pdo->prepare('UPDATE forum_design_drafts SET base_release_version = 1 WHERE id = ?');
        $upd->execute([$draftId]);

        $this->expectException(HttpException::class);
        $this->expectExceptionCode(409);
        $this->publishService->publish($draftId, 1, null, 'Conflicting release');
    }

    public function testRollbackServiceListsReleasesAndRestoresDraft(): void
    {
        $draft = $this->draftService->getOrCreateDraft('default', 'default', 1);
        $draftId = (int)$draft['id'];

        $pub = $this->publishService->publish($draftId, 1, null, 'Release for rollback test');
        $releaseId = (int)$pub['release_id'];

        $releases = $this->rollbackService->getReleases('default', 'default');
        self::assertNotEmpty($releases);
        self::assertSame($releaseId, $releases[0]['id']);

        $restoredDraft = $this->rollbackService->restoreDraftFromRelease($releaseId, 1, false);
        self::assertNotNull($restoredDraft);
        self::assertArrayHasKey('documents', $restoredDraft);
    }
}
