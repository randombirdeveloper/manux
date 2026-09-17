<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Database\Connection;
use App\Database\EntityManager;
use App\Domain\Entities\Category;
use App\Domain\Entities\TopicTemplate;
use App\Domain\Entities\User;
use App\Http\Controllers\Api\V1\TopicTemplateApiController;
use App\Http\Psr7Request;
use App\Infrastructure\Persistence\DatabaseTopicTemplateRepository;
use App\Modules\Forum\Infrastructure\Persistence\DatabaseTopicDraftRepository;
use App\Plugins\TopicDraftPlugin\Controllers\DraftApiController;
use App\Security\IdempotencyService;
use PHPUnit\Framework\TestCase;

final class TopicTemplatesAndDraftReliabilityTest extends TestCase
{
    private Connection $connection;
    private EntityManager $em;

    protected function setUp(): void
    {
        $this->connection = new Connection();
        $this->em = new EntityManager($this->connection);
    }

    public function testTopicTemplatesApiControllerValidatesCategoryAndReturnsTemplates(): void
    {
        $tenantId = 201;
        $cat = new Category();
        $cat->id = 2011;
        $cat->name = 'Template Category';
        $cat->slug = 'template-category-2011';
        $cat->tenant_id = $tenantId;
        $cat->is_active = true;
        $this->em->save($cat);

        $templateRepo = new DatabaseTopicTemplateRepository($this->connection);
        $tpl = new TopicTemplate();
        $tpl->tenant_id = (string)$tenantId;
        $tpl->category_id = $cat->id;
        $tpl->type = 'discussion';
        $tpl->title = 'Bug Report Template';
        $tpl->template_content = '## Bug Description\n\n## Steps to Reproduce';
        $tpl->is_default = 1;
        $templateRepo->save($tpl);

        $controller = new TopicTemplateApiController($templateRepo);

        $invalidReq = (new Psr7Request('GET', '/api/v1/topic-templates'))->withAttribute('tenant_id', (string)$tenantId);
        $invalidResp = $controller->index($invalidReq);
        self::assertSame(422, $invalidResp->getStatusCode());

        $validReq = (new Psr7Request('GET', "/api/v1/topic-templates?category_id={$cat->id}&default_only=1"))->withAttribute('tenant_id', (string)$tenantId);
        $validResp = $controller->index($validReq);
        self::assertSame(200, $validResp->getStatusCode());
        $payload = json_decode((string)$validResp->getBody(), true);
        self::assertTrue($payload['success']);
        self::assertSame('Bug Report Template', $payload['data']['name']);
        self::assertStringContainsString('Steps to Reproduce', $payload['data']['template_content']);
    }

    public function testDraftSavingEnforcesRevisionConcurrencyAndReturns409OnStaleRevision(): void
    {
        $draftRepo = new DatabaseTopicDraftRepository($this->connection);
        $controller = new DraftApiController($draftRepo);
        $userId = 20201;
        $tenantId = 202;

        $initialBody = json_encode([
            'type' => 'thread',
            'category_id' => 10,
            'title' => 'Initial Draft Title',
            'content' => 'Initial content',
        ]);
        $req1 = (new Psr7Request('POST', '/api/v1/drafts', ['Content-Type' => 'application/json'], (string)$initialBody))
            ->withAttribute('auth_user_id', $userId)
            ->withAttribute('tenant_id', $tenantId);
        $resp1 = $controller->save($req1);
        self::assertSame(200, $resp1->getStatusCode());
        $data1 = json_decode((string)$resp1->getBody(), true);
        self::assertSame(1, $data1['revision']);

        $updateBody = json_encode([
            'type' => 'thread',
            'category_id' => 10,
            'title' => 'Updated Draft Title',
            'content' => 'Updated content',
            'revision' => 1,
        ]);
        $req2 = (new Psr7Request('POST', '/api/v1/drafts', ['Content-Type' => 'application/json'], (string)$updateBody))
            ->withAttribute('auth_user_id', $userId)
            ->withAttribute('tenant_id', $tenantId);
        $resp2 = $controller->save($req2);
        self::assertSame(200, $resp2->getStatusCode());
        $data2 = json_decode((string)$resp2->getBody(), true);
        self::assertSame(2, $data2['revision']);

        $staleBody = json_encode([
            'type' => 'thread',
            'category_id' => 10,
            'title' => 'Stale Conflicting Edit',
            'content' => 'Stale content',
            'revision' => 1,
        ]);
        $req3 = (new Psr7Request('POST', '/api/v1/drafts', ['Content-Type' => 'application/json'], (string)$staleBody))
            ->withAttribute('auth_user_id', $userId)
            ->withAttribute('tenant_id', $tenantId);
        $resp3 = $controller->save($req3);
        self::assertSame(409, $resp3->getStatusCode());
        $data3 = json_decode((string)$resp3->getBody(), true);
        self::assertFalse($data3['success']);
        self::assertSame('draft_conflict', $data3['error']);
    }

    public function testIdempotencyServiceStoresAndRetrievesPayload(): void
    {
        $service = new IdempotencyService($this->connection);
        $tenantId = 203;
        $userId = 20301;
        $key = 'req-idem-' . uniqid();

        self::assertNull($service->find($tenantId, $userId, $key));

        $service->record($tenantId, $userId, $key, 'thread', 999, '/threads/999', 302);

        $found = $service->find($tenantId, $userId, $key);
        self::assertNotNull($found);
        self::assertSame('/threads/999', $found['response_payload']);
        self::assertSame(302, (int)$found['status_code']);
    }
}
