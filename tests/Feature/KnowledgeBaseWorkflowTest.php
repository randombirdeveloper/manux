<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Database\Connection;
use App\Database\EntityManager;
use App\Domain\Entities\Category;
use App\Domain\Entities\User;
use App\Http\Controllers\Api\V1\KnowledgeBaseApiController;
use App\Http\Psr7Request;
use App\Infrastructure\Persistence\DatabaseCommunityFeatureRepository;
use App\Infrastructure\Persistence\DatabaseKnowledgeBaseRepository;
use App\Modules\Discovery\Application\Service\KnowledgeBaseService;
use PHPUnit\Framework\TestCase;
use Tests\Fixtures\PrincipalAuthorizationFake;

final class KnowledgeBaseWorkflowTest extends TestCase
{
    private Connection $connection;
    private EntityManager $em;
    private DatabaseCommunityFeatureRepository $featureRepo;
    private DatabaseKnowledgeBaseRepository $repo;
    private KnowledgeBaseService $service;
    private KnowledgeBaseApiController $controller;

    protected function setUp(): void
    {
        $this->connection = new Connection();
        $this->em = new EntityManager($this->connection);
        $this->featureRepo = new DatabaseCommunityFeatureRepository($this->connection);
        $this->repo = new DatabaseKnowledgeBaseRepository($this->connection);
        $this->service = new KnowledgeBaseService($this->repo, $this->featureRepo, $this->connection);
        $roles = [];
        $perms = [];
        for ($i = 700; $i <= 710; $i++) {
            $roles[$i] = 2;
            $perms[$i] = ['system.admin_access', 'knowledge.manage'];
        }
        $auth = new PrincipalAuthorizationFake($roles, $perms);
        $this->controller = new KnowledgeBaseApiController($this->service, $auth);
    }

    private function createTestUser(int $id, string $username, string $role = 'member', string $tenantId = '1'): User
    {
        $user = new User();
        $user->id = $id;
        $user->username = $username;
        $user->email = "{$username}@example.com";
        $user->password_hash = 'secret_hash';
        $user->tenant_id = $tenantId;
        $user->role = $role;
        $this->em->save($user);
        return $user;
    }

    private function createTestCategory(int $id, string $name, string $tenantId = '1'): Category
    {
        $cat = new Category();
        $cat->id = $id;
        $cat->name = $name;
        $cat->slug = 'cat-kb-' . $id;
        $cat->tenant_id = (int)$tenantId;
        $this->em->save($cat);
        return $cat;
    }

    public function testKnowledgeBaseDisabledByDefaultAndReturns403(): void
    {
        $user = $this->createTestUser(701, 'user701', 'member', '140');

        $req = (new Psr7Request('GET', '/api/v1/knowledge/guides'))
            ->withAttribute('tenant_id', '140')
            ->withAttribute('auth_user_id', $user->id);

        $resp = $this->controller->index($req);
        self::assertSame(403, $resp->getStatusCode());

        $payload = json_decode((string)$resp->getBody(), true);
        self::assertFalse($payload['success']);
        self::assertSame('feature_disabled', $payload['error']);
    }

    public function testProposeReviewPublishAndPublicConsumption(): void
    {
        $tenantId = '150';
        $this->featureRepo->setFeature('knowledge_base', true, $tenantId);

        $member = $this->createTestUser(702, 'member702', 'member', $tenantId);
        $editor = $this->createTestUser(703, 'editor703', 'admin', $tenantId);
        $cat = $this->createTestCategory(8001, 'DevOps Guides', $tenantId);

        $proposeReq = (new Psr7Request('POST', '/api/v1/knowledge/propose'))
            ->withAttribute('tenant_id', $tenantId)
            ->withAttribute('auth_user_id', $member->id)
            ->withParsedBody([
                'title' => 'Complete Docker CI/CD Guide',
                'body' => '## Docker CI/CD\nStep 1: Build image\nStep 2: Push to registry',
                'summary' => 'Learn how to configure robust Docker pipelines',
                'category_id' => $cat->id,
                'locale' => 'en',
            ]);

        $proposeResp = $this->controller->propose($proposeReq);
        self::assertSame(201, $proposeResp->getStatusCode());
        $proposePayload = json_decode((string)$proposeResp->getBody(), true);
        self::assertTrue($proposePayload['success']);
        $guideId = (int)$proposePayload['data']['id'];

        $queueReq = (new Psr7Request('GET', '/api/v1/admin/knowledge/queue'))
            ->withAttribute('tenant_id', $tenantId)
            ->withAttribute('auth_user_id', $editor->id);
        $queueResp = $this->controller->adminQueue($queueReq);
        self::assertSame(200, $queueResp->getStatusCode());
        $queuePayload = json_decode((string)$queueResp->getBody(), true);
        self::assertCount(1, $queuePayload['data']);
        self::assertSame('Complete Docker CI/CD Guide', $queuePayload['data'][0]['title']);

        $reviewReq = (new Psr7Request('POST', "/api/v1/admin/knowledge/guides/{$guideId}/review"))
            ->withAttribute('tenant_id', $tenantId)
            ->withAttribute('auth_user_id', $editor->id)
            ->withParsedBody([
                'action' => 'publish',
                'notes' => 'Excellent guide, approved for publication.',
            ]);
        $reviewResp = $this->controller->adminReview($reviewReq, $guideId);
        self::assertSame(200, $reviewResp->getStatusCode());
        $reviewPayload = json_decode((string)$reviewResp->getBody(), true);
        self::assertTrue($reviewPayload['success']);
        self::assertSame('published', $reviewPayload['data']['status']);

        $listReq = (new Psr7Request('GET', '/api/v1/knowledge/guides'))
            ->withAttribute('tenant_id', $tenantId);
        $listResp = $this->controller->index($listReq);
        self::assertSame(200, $listResp->getStatusCode());
        $listPayload = json_decode((string)$listResp->getBody(), true);
        self::assertCount(1, $listPayload['data']);
        self::assertSame('Complete Docker CI/CD Guide', $listPayload['data'][0]['title']);

        $showReq = (new Psr7Request('GET', "/api/v1/knowledge/guides/{$guideId}"))
            ->withAttribute('tenant_id', $tenantId);
        $showResp = $this->controller->show($showReq, $guideId);
        self::assertSame(200, $showResp->getStatusCode());
        $showPayload = json_decode((string)$showResp->getBody(), true);
        self::assertSame('Complete Docker CI/CD Guide', $showPayload['data']['title']);
        self::assertArrayHasKey('schema_org', $showPayload['data']);
        self::assertSame('TechArticle', $showPayload['data']['schema_org']['@type']);
        self::assertSame('Complete Docker CI/CD Guide', $showPayload['data']['schema_org']['headline']);
    }

    public function testGuideRejectionWorkflow(): void
    {
        $tenantId = '160';
        $this->featureRepo->setFeature('knowledge_base', true, $tenantId);

        $member = $this->createTestUser(704, 'member704', 'member', $tenantId);
        $editor = $this->createTestUser(705, 'editor705', 'admin', $tenantId);
        $cat = $this->createTestCategory(8002, 'General Guides', $tenantId);

        $proposeReq = (new Psr7Request('POST', '/api/v1/knowledge/propose'))
            ->withAttribute('tenant_id', $tenantId)
            ->withAttribute('auth_user_id', $member->id)
            ->withParsedBody([
                'title' => 'Incomplete Guide',
                'body' => 'Short body text',
                'category_id' => $cat->id,
            ]);
        $proposeResp = $this->controller->propose($proposeReq);
        $proposePayload = json_decode((string)$proposeResp->getBody(), true);
        $guideId = (int)$proposePayload['data']['id'];

        $rejectReq = (new Psr7Request('POST', "/api/v1/admin/knowledge/guides/{$guideId}/review"))
            ->withAttribute('tenant_id', $tenantId)
            ->withAttribute('auth_user_id', $editor->id)
            ->withParsedBody([
                'action' => 'reject',
                'notes' => 'Please provide more details and code samples.',
            ]);
        $rejectResp = $this->controller->adminReview($rejectReq, $guideId);
        self::assertSame(200, $rejectResp->getStatusCode());
        $rejectPayload = json_decode((string)$rejectResp->getBody(), true);
        self::assertSame('rejected', $rejectPayload['data']['status']);

        $guide = $this->repo->findGuide($guideId, $tenantId);
        self::assertNotNull($guide);
        self::assertSame('rejected', $guide->getStatus()->toLegacyString());
    }
}
