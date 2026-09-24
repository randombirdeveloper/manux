<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Exceptions\ForbiddenException;
use App\Http\Controllers\Api\V1\LiveDesignApiController;
use App\Http\Psr7Request;
use App\Auth\RbacEngine;
use App\Modules\Experience\Application\Service\DesignDraftService;
use App\Modules\Experience\Application\Service\DesignPublishService;
use App\Modules\Experience\Application\Service\DesignRollbackService;
use App\View\Components\ComponentRegistry;
use App\Infrastructure\Persistence\EntityManagerCategoryRepository;
use App\Infrastructure\Persistence\EntityManagerUserRepository;
use PHPUnit\Framework\TestCase;

final class LiveDesignAdminPermissionTest extends TestCase
{
    private Connection $connection;
    private EntityManager $em;
    private LiveDesignApiController $controller;

    protected function setUp(): void
    {
        $_SESSION = [];
        $this->connection = new Connection(['driver' => 'sqlite', 'database' => ':memory:']);
        (new MigrationRunner($this->connection))->runUp();
        $this->em = new EntityManager($this->connection);

        $now = date('Y-m-d H:i:s');
        $this->em->tableUpsert('roles', ['id' => 1, 'name' => 'admin', 'slug' => 'admin', 'created_at' => $now, 'updated_at' => $now], ['id']);
        $this->em->tableUpsert('roles', ['id' => 5, 'name' => 'member', 'slug' => 'member', 'created_at' => $now, 'updated_at' => $now], ['id']);
        $this->em->tableUpsert('users', ['id' => 1, 'username' => 'superadmin', 'email' => 'admin@example.com', 'password_hash' => 'hash', 'role_id' => 1, 'created_at' => $now, 'updated_at' => $now], ['id']);
        $this->em->tableUpsert('users', ['id' => 2, 'username' => 'regular', 'email' => 'user@example.com', 'password_hash' => 'hash', 'role_id' => 5, 'created_at' => $now, 'updated_at' => $now], ['id']);

        $draftService = new DesignDraftService($this->em);
        $publishService = new DesignPublishService($this->em, $draftService);
        $rollbackService = new DesignRollbackService($this->em, $draftService);
        $registry = new ComponentRegistry();
        $catRepo = new EntityManagerCategoryRepository($this->em);
        $userRepo = new EntityManagerUserRepository($this->em);
        $rbac = new RbacEngine();

        $this->controller = new LiveDesignApiController(
            draftService: $draftService,
            publishService: $publishService,
            rollbackService: $rollbackService,
            registry: $registry,
            categoryRepository: $catRepo,
            userRepository: $userRepo,
            rbac: $rbac
        );
    }

    protected function tearDown(): void
    {
        $_SESSION = [];
        parent::tearDown();
    }

    public function testSuperAdminUserId1CanAccessCatalog(): void
    {
        $request = (new Psr7Request('GET', '/api/v1/forum-design/catalog'))
            ->withAttribute('auth_user_id', 1);

        $response = $this->controller->catalog($request);
        self::assertSame(200, $response->getStatusCode());
        $body = json_decode((string)$response->getBody(), true);
        self::assertTrue($body['success']);
    }

    public function testSessionAdminCanAccessCatalog(): void
    {
        $_SESSION['is_admin'] = 1;
        $request = (new Psr7Request('GET', '/api/v1/forum-design/catalog'))
            ->withAttribute('auth_user_id', 2);

        $response = $this->controller->catalog($request);
        self::assertSame(200, $response->getStatusCode());
        unset($_SESSION['is_admin']);
    }

    public function testUnauthorizedUserReceivesForbiddenException(): void
    {
        $this->expectException(ForbiddenException::class);

        $request = (new Psr7Request('GET', '/api/v1/forum-design/catalog'))
            ->withAttribute('auth_user_id', 2);

        $this->controller->catalog($request);
    }

    public function testUpdateDraftAcceptsDraftVersionInPayloadWithout409(): void
    {
        $createReq = (new Psr7Request('GET', '/api/v1/forum-design/drafts'))
            ->withAttribute('auth_user_id', 1);
        $draftResp = $this->controller->getDrafts($createReq);
        $draftData = json_decode((string)$draftResp->getBody(), true)['data'];
        $draftId = (int)$draftData['id'];

        $raw = json_encode([
            'draft_version' => 1,
            'documents' => ['shell' => ['nodes' => []]],
        ]);
        $updateReq = (new Psr7Request('PUT', '/api/v1/forum-design/drafts/' . $draftId, [], $raw))
            ->withAttribute('auth_user_id', 1)
            ->withAttribute('id', $draftId);

        $response = $this->controller->updateDraft($updateReq, $draftId);
        self::assertSame(200, $response->getStatusCode());
        $body = json_decode((string)$response->getBody(), true);
        self::assertSame(2, $body['data']['draft_version']);
    }

    public function testUpdateDraftAcceptsHeaderExpectedVersion(): void
    {
        $createReq = (new Psr7Request('GET', '/api/v1/forum-design/drafts'))
            ->withAttribute('auth_user_id', 1);
        $draftResp = $this->controller->getDrafts($createReq);
        $draftData = json_decode((string)$draftResp->getBody(), true)['data'];
        $draftId = (int)$draftData['id'];

        $raw = json_encode([
            'documents' => ['shell' => ['nodes' => []]],
        ]);
        $updateReq = (new Psr7Request('PUT', '/api/v1/forum-design/drafts/' . $draftId, [
            'X-Expected-Version' => '1',
        ], $raw))
            ->withAttribute('auth_user_id', 1)
            ->withAttribute('id', $draftId);

        $response = $this->controller->updateDraft($updateReq, $draftId);
        self::assertSame(200, $response->getStatusCode());
    }

    public function testUpdateDraftReturns409OnTrulyStaleVersion(): void
    {
        $createReq = (new Psr7Request('GET', '/api/v1/forum-design/drafts'))
            ->withAttribute('auth_user_id', 1);
        $draftResp = $this->controller->getDrafts($createReq);
        $draftData = json_decode((string)$draftResp->getBody(), true)['data'];
        $draftId = (int)$draftData['id'];

        $raw = json_encode([
            'draft_version' => 1,
            'documents' => ['shell' => ['nodes' => []]],
        ]);
        $updateReq1 = (new Psr7Request('PUT', '/api/v1/forum-design/drafts/' . $draftId, [], $raw))
            ->withAttribute('auth_user_id', 1)
            ->withAttribute('id', $draftId);
        $this->controller->updateDraft($updateReq1, $draftId);

        $staleReq = (new Psr7Request('PUT', '/api/v1/forum-design/drafts/' . $draftId, [], $raw))
            ->withAttribute('auth_user_id', 1)
            ->withAttribute('id', $draftId);

        $response = $this->controller->updateDraft($staleReq, $draftId);
        self::assertSame(409, $response->getStatusCode());
    }
}
