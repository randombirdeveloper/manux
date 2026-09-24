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

class PageBuilderAutosaveConflictTest extends TestCase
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

    public function testDraftVersionIncrementsOnSuccessfulAutosave(): void
    {
        $getDraftReq = (new Psr7Request('GET', '/api/v1/forum-design/drafts'))->withAttribute('auth_user_id', 1);
        $draftResp = $this->controller->getDrafts($getDraftReq);
        $draftData = json_decode((string)$draftResp->getBody(), true)['data'];
        $draftId = (int)$draftData['id'];
        $this->assertSame(1, (int)$draftData['draft_version']);

        $updateReq1 = (new Psr7Request('PUT', '/api/v1/forum-design/drafts/' . $draftId, [], json_encode([
            'expected_version' => 1,
            'documents' => ['shell' => ['nodes' => []]],
        ])))->withAttribute('auth_user_id', 1)->withAttribute('id', $draftId);

        $resp1 = $this->controller->updateDraft($updateReq1, $draftId);
        $this->assertSame(200, $resp1->getStatusCode());
        $body1 = json_decode((string)$resp1->getBody(), true);
        $this->assertSame(2, (int)$body1['data']['draft_version']);

        $updateReq2 = (new Psr7Request('PUT', '/api/v1/forum-design/drafts/' . $draftId, [], json_encode([
            'expected_version' => 2,
            'documents' => ['shell' => ['nodes' => [['id' => 'sec-1']]]],
        ])))->withAttribute('auth_user_id', 1)->withAttribute('id', $draftId);

        $resp2 = $this->controller->updateDraft($updateReq2, $draftId);
        $this->assertSame(200, $resp2->getStatusCode());
        $body2 = json_decode((string)$resp2->getBody(), true);
        $this->assertSame(3, (int)$body2['data']['draft_version']);
    }

    public function testStaleExpectedVersionReturns409Conflict(): void
    {
        $getDraftReq = (new Psr7Request('GET', '/api/v1/forum-design/drafts'))->withAttribute('auth_user_id', 1);
        $draftResp = $this->controller->getDrafts($getDraftReq);
        $draftData = json_decode((string)$draftResp->getBody(), true)['data'];
        $draftId = (int)$draftData['id'];

        $updateReq1 = (new Psr7Request('PUT', '/api/v1/forum-design/drafts/' . $draftId, [], json_encode([
            'expected_version' => 1,
            'documents' => ['shell' => ['nodes' => []]],
        ])))->withAttribute('auth_user_id', 1)->withAttribute('id', $draftId);
        $resp1 = $this->controller->updateDraft($updateReq1, $draftId);
        $this->assertSame(200, $resp1->getStatusCode());

        $conflictReq = (new Psr7Request('PUT', '/api/v1/forum-design/drafts/' . $draftId, [], json_encode([
            'expected_version' => 1,
            'documents' => ['shell' => ['nodes' => []]],
        ])))->withAttribute('auth_user_id', 1)->withAttribute('id', $draftId);

        $conflictResp = $this->controller->updateDraft($conflictReq, $draftId);
        $this->assertSame(409, $conflictResp->getStatusCode());
        $conflictBody = json_decode((string)$conflictResp->getBody(), true);
        $this->assertSame('version_conflict', $conflictBody['error']);

        $resolvedReq = (new Psr7Request('PUT', '/api/v1/forum-design/drafts/' . $draftId, [], json_encode([
            'expected_version' => 2,
            'documents' => ['shell' => ['nodes' => []]],
        ])))->withAttribute('auth_user_id', 1)->withAttribute('id', $draftId);

        $resolvedResp = $this->controller->updateDraft($resolvedReq, $draftId);
        $this->assertSame(200, $resolvedResp->getStatusCode());
    }
}
