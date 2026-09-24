<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Http\Controllers\Api\V1\LiveDesignApiController;
use App\Http\Psr7Request;
use App\Infrastructure\Persistence\EntityManagerCategoryRepository;
use App\Infrastructure\Persistence\EntityManagerUserRepository;
use App\Modules\Experience\Application\Service\DesignDraftService;
use App\Modules\Experience\Application\Service\DesignPublishService;
use App\Modules\Experience\Application\Service\DesignRollbackService;
use App\View\Components\ComponentRegistry;
use PHPUnit\Framework\TestCase;

class PageBuilderPublishRollbackTest extends TestCase
{
    private EntityManager $em;
    private LiveDesignApiController $controller;

    protected function setUp(): void
    {
        parent::setUp();

        $_SESSION = ['is_admin' => 1];
        $connection = new Connection(['driver' => 'sqlite', 'database' => ':memory:']);
        (new MigrationRunner($connection))->runUp();
        $this->em = new EntityManager($connection);

        $now = date('Y-m-d H:i:s');
        $this->em->tableUpsert('roles', ['id' => 1, 'name' => 'admin', 'slug' => 'admin', 'created_at' => $now, 'updated_at' => $now], ['id']);
        $this->em->tableUpsert('users', ['id' => 1, 'username' => 'admin', 'email' => 'admin@test.com', 'password_hash' => 'h', 'role_id' => 1, 'created_at' => $now, 'updated_at' => $now], ['id']);

        $draftService = new DesignDraftService($this->em);
        $publishService = new DesignPublishService($this->em, $draftService);
        $rollbackService = new DesignRollbackService($this->em, $draftService);
        $registry = new ComponentRegistry();
        $catRepo = new EntityManagerCategoryRepository($this->em);
        $userRepo = new EntityManagerUserRepository($this->em);

        $this->controller = new LiveDesignApiController(
            draftService: $draftService,
            publishService: $publishService,
            rollbackService: $rollbackService,
            registry: $registry,
            categoryRepository: $catRepo,
            userRepository: $userRepo
        );
    }

    protected function tearDown(): void
    {
        $_SESSION = [];
        parent::tearDown();
    }

    public function testPublishCreatesReleaseAndUpdatesState(): void
    {
        $getDraftReq = (new Psr7Request('GET', '/api/v1/forum-design/drafts'))->withAttribute('auth_user_id', 1);
        $draftResp = $this->controller->getDrafts($getDraftReq);
        $draftData = json_decode((string)$draftResp->getBody(), true)['data'];
        $draftId = (int)$draftData['id'];

        $publishReq = (new Psr7Request('POST', '/api/v1/forum-design/drafts/' . $draftId . '/publish', [], json_encode([
            'note' => 'Initial release test',
        ])))->withAttribute('auth_user_id', 1)->withAttribute('id', $draftId);

        $pubResp = $this->controller->publishDraft($publishReq, $draftId);
        $this->assertSame(200, $pubResp->getStatusCode());

        $body = json_decode((string)$pubResp->getBody(), true);
        $this->assertTrue($body['success']);
        $this->assertGreaterThanOrEqual(1, $body['data']['release_version']);

        $pdo = $this->em->getConnection()->getPdo();
        $stateStmt = $pdo->query("SELECT active_release_version FROM forum_design_state WHERE tenant_id = 'default' AND theme = 'default'");
        $activeVer = (int)$stateStmt->fetchColumn();
        $this->assertSame($body['data']['release_version'], $activeVer);

        $relStmt = $pdo->query("SELECT count(*) FROM forum_design_releases WHERE tenant_id = 'default' AND theme = 'default'");
        $this->assertSame(1, (int)$relStmt->fetchColumn());
    }

    public function testIdempotentPublishDoesNotDuplicateRelease(): void
    {
        $getDraftReq = (new Psr7Request('GET', '/api/v1/forum-design/drafts'))->withAttribute('auth_user_id', 1);
        $draftResp = $this->controller->getDrafts($getDraftReq);
        $draftData = json_decode((string)$draftResp->getBody(), true)['data'];
        $draftId = (int)$draftData['id'];

        $idempKey = 'key_unique_12345';
        $payload = json_encode(['idempotency_key' => $idempKey, 'note' => 'First try']);

        $req1 = (new Psr7Request('POST', '/api/v1/forum-design/drafts/' . $draftId . '/publish', [], $payload))
            ->withAttribute('auth_user_id', 1)->withAttribute('id', $draftId);
        $resp1 = $this->controller->publishDraft($req1, $draftId);
        $this->assertSame(200, $resp1->getStatusCode());

        $req2 = (new Psr7Request('POST', '/api/v1/forum-design/drafts/' . $draftId . '/publish', [], $payload))
            ->withAttribute('auth_user_id', 1)->withAttribute('id', $draftId);
        $resp2 = $this->controller->publishDraft($req2, $draftId);
        $this->assertSame(200, $resp2->getStatusCode());

        $body2 = json_decode((string)$resp2->getBody(), true);
        $this->assertTrue(!empty($body2['data']['is_duplicate']));

        $pdo = $this->em->getConnection()->getPdo();
        $relCount = (int)$pdo->query("SELECT count(*) FROM forum_design_releases WHERE idempotency_key = '{$idempKey}'")->fetchColumn();
        $this->assertSame(1, $relCount);
    }

    public function testReleasesListAndRestoreDraft(): void
    {
        $getDraftReq = (new Psr7Request('GET', '/api/v1/forum-design/drafts'))->withAttribute('auth_user_id', 1);
        $draftResp = $this->controller->getDrafts($getDraftReq);
        $draftData = json_decode((string)$draftResp->getBody(), true)['data'];
        $draftId = (int)$draftData['id'];

        $pubReq = (new Psr7Request('POST', '/api/v1/forum-design/drafts/' . $draftId . '/publish', [], json_encode([
            'note' => 'Release 1',
        ])))->withAttribute('auth_user_id', 1)->withAttribute('id', $draftId);
        $pubResp = $this->controller->publishDraft($pubReq, $draftId);
        $releaseId = (int)json_decode((string)$pubResp->getBody(), true)['data']['release_id'];

        $releasesReq = (new Psr7Request('GET', '/api/v1/forum-design/releases'))->withAttribute('auth_user_id', 1);
        $releasesResp = $this->controller->releases($releasesReq);
        $this->assertSame(200, $releasesResp->getStatusCode());

        $releasesBody = json_decode((string)$releasesResp->getBody(), true);
        $this->assertNotEmpty($releasesBody['data']['releases']);
        $this->assertSame($releaseId, (int)$releasesBody['data']['releases'][0]['id']);

        $restoreReq = (new Psr7Request('POST', '/api/v1/forum-design/releases/' . $releaseId . '/restore', [], json_encode([])))
            ->withAttribute('auth_user_id', 1)->withAttribute('id', $releaseId);
        $restoreResp = $this->controller->restoreDraft($restoreReq, $releaseId);
        $this->assertSame(200, $restoreResp->getStatusCode());

        $restoredBody = json_decode((string)$restoreResp->getBody(), true);
        $this->assertTrue($restoredBody['success']);
        $this->assertNotEmpty($restoredBody['data']['draft']);
    }
}
