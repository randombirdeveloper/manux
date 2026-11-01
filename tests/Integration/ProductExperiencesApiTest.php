<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Http\Controllers\Api\V1\ClubApiController;
use App\Http\Controllers\Api\V1\ContinueHubApiController;
use App\Http\Controllers\Api\V1\KnowledgeBaseApiController;
use App\Http\Controllers\Api\V1\OnboardingApiController;
use App\Http\Psr7Request;
use App\Modules\Discovery\Application\Service\KnowledgeBaseService;
use App\Modules\Engagement\Application\Service\ClubService;
use App\Modules\Engagement\Application\Service\ContinueHubQueryService;
use App\Modules\IdentityAccess\Application\Service\OnboardingService;
use PHPUnit\Framework\TestCase;

final class ProductExperiencesApiTest extends TestCase
{
    private Connection $connection;
    private EntityManager $em;

    protected function setUp(): void
    {
        parent::setUp();
        $this->connection = new Connection(['driver' => 'sqlite', 'database' => ':memory:']);
        (new MigrationRunner($this->connection))->runUp();
        $this->em = new EntityManager($this->connection);
    }

    public function testContinueHubReturnsPersonalizedSections(): void
    {
        $now = date('Y-m-d H:i:s');
        $this->em->query('thread_drafts')->insert([
            'user_id' => 42,
            'tenant_id' => 'default',
            'category_id' => 1,
            'title' => 'My Default Draft',
            'content' => 'Draft body',
            'draft_type' => 'thread',
            'created_at' => $now,
            'updated_at' => $now,
        ]);
        $this->em->query('thread_drafts')->insert([
            'user_id' => 42,
            'tenant_id' => 'other-tenant',
            'category_id' => 2,
            'title' => 'Other Tenant Draft',
            'content' => 'Other body',
            'draft_type' => 'thread',
            'created_at' => $now,
            'updated_at' => $now,
        ]);

        $service = new ContinueHubQueryService($this->em);
        $controller = new ContinueHubApiController($service);

        $request = (new Psr7Request('GET', '/api/v1/me/home'))
            ->withAttribute('auth_user_id', 42)
            ->withAttribute('tenant_id', 'default');

        $response = $controller->index($request);
        self::assertSame(200, $response->getStatusCode());

        $body = json_decode((string)$response->getBody(), true);
        self::assertArrayHasKey('data', $body);
        self::assertArrayHasKey('in_progress_reads', $body['data']);
        self::assertArrayHasKey('followed_updates', $body['data']);
        self::assertArrayHasKey('active_drafts', $body['data']);
        self::assertArrayHasKey('unanswered_topics', $body['data']);
        self::assertCount(1, $body['data']['active_drafts']);
        self::assertSame('My Default Draft', $body['data']['active_drafts'][0]['title']);
    }

    public function testOnboardingLifecycle(): void
    {
        $service = new OnboardingService($this->em);
        $controller = new OnboardingApiController($service);

        $requestGet = (new Psr7Request('GET', '/api/v1/me/onboarding'))
            ->withAttribute('auth_user_id', 10)
            ->withAttribute('tenant_id', 'default');

        $responseGet = $controller->index($requestGet);
        self::assertSame(200, $responseGet->getStatusCode());
        $bodyGet = json_decode((string)$responseGet->getBody(), true);
        $dataGet = $bodyGet['data'] ?? $bodyGet;
        self::assertSame(1, (int)$dataGet['current_step']);
        self::assertFalse((bool)$dataGet['is_completed']);

        $requestStep = (new Psr7Request('POST', '/api/v1/me/onboarding/step'))
            ->withAttribute('auth_user_id', 10)
            ->withAttribute('tenant_id', 'default')
            ->withParsedBody(['step' => 2, 'interests' => ['gaming', 'anime']]);

        $responseStep = $controller->saveStep($requestStep);
        self::assertSame(200, $responseStep->getStatusCode());

        $responseGet2 = $controller->index($requestGet);
        $bodyGet2 = json_decode((string)$responseGet2->getBody(), true);
        $dataGet2 = $bodyGet2['data'] ?? $bodyGet2;
        self::assertSame(2, (int)$dataGet2['current_step']);
        self::assertSame(['gaming', 'anime'], $dataGet2['selected_interests']);

        $requestSkip = (new Psr7Request('POST', '/api/v1/me/onboarding/skip'))
            ->withAttribute('auth_user_id', 10)
            ->withAttribute('tenant_id', 'default');

        $responseSkip = $controller->skip($requestSkip);
        self::assertSame(200, $responseSkip->getStatusCode());

        $responseGet3 = $controller->index($requestGet);
        $bodyGet3 = json_decode((string)$responseGet3->getBody(), true);
        $dataGet3 = $bodyGet3['data'] ?? $bodyGet3;
        self::assertTrue((bool)$dataGet3['is_completed']);
    }

    public function testClubLifecycleProposalAndReview(): void
    {
        $service = new ClubService($this->em);
        $controller = new ClubApiController($service);

        $requestPropose = (new Psr7Request('POST', '/api/v1/clubs/propose'))
            ->withAttribute('auth_user_id', 5)
            ->withAttribute('tenant_id', 'default')
            ->withParsedBody(['name' => 'Book Club', 'slug' => 'book-club', 'description' => 'A reading club']);

        $responsePropose = $controller->propose($requestPropose);
        self::assertSame(201, $responsePropose->getStatusCode());
        $bodyPropose = json_decode((string)$responsePropose->getBody(), true);
        $clubData = $bodyPropose['data'] ?? $bodyPropose;
        self::assertSame('book-club', $clubData['slug']);

        $requestReview = (new Psr7Request('POST', '/api/v1/admin/clubs/1/review'))
            ->withAttribute('auth_user_id', 1)
            ->withParsedBody(['approve' => true]);

        $responseReview = $controller->review($requestReview, '1');
        self::assertSame(200, $responseReview->getStatusCode());

        $requestList = (new Psr7Request('GET', '/api/v1/clubs'))
            ->withAttribute('tenant_id', 'default');

        $responseList = $controller->index($requestList);
        self::assertSame(200, $responseList->getStatusCode());
        $bodyList = json_decode((string)$responseList->getBody(), true);
        $clubs = $bodyList['data'] ?? $bodyList;
        self::assertNotEmpty($clubs);
        self::assertSame('Book Club', $clubs[0]['name']);
    }

    public function testKnowledgeGuideStepsAndCompletion(): void
    {
        $service = new KnowledgeBaseService(null, null, $this->connection);
        $controller = new KnowledgeBaseApiController($service);

        $this->em->query('community_features')->insert([
            'tenant_id' => 'default',
            'feature_key' => 'knowledge_base',
            'is_enabled' => 1,
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        $this->em->query('knowledge_guide_steps')->where('guide_id', 1)->delete();

        $this->em->query('knowledge_guide_steps')->insert([
            'guide_id' => 1,
            'step_order' => 1,
            'title' => 'Step 1: Introduction',
            'body' => 'Welcome to the guide',
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s'),
        ]);

        $requestSteps = (new Psr7Request('GET', '/api/v1/knowledge/guides/1/steps'))
            ->withAttribute('auth_user_id', 7);

        $responseSteps = $controller->steps($requestSteps, 1);
        self::assertSame(200, $responseSteps->getStatusCode());
        $bodySteps = json_decode((string)$responseSteps->getBody(), true);
        $steps = $bodySteps['data'] ?? $bodySteps;
        self::assertCount(1, $steps);
        self::assertFalse($steps[0]['is_completed']);

        $requestComplete = (new Psr7Request('POST', '/api/v1/knowledge/guides/1/steps/1/complete'))
            ->withAttribute('auth_user_id', 7);

        $responseComplete = $controller->completeStep($requestComplete, 1, 1);
        self::assertSame(200, $responseComplete->getStatusCode());

        $responseStepsAfter = $controller->steps($requestSteps, 1);
        $bodyStepsAfter = json_decode((string)$responseStepsAfter->getBody(), true);
        $stepsAfter = $bodyStepsAfter['data'] ?? $bodyStepsAfter;
        self::assertTrue($stepsAfter[0]['is_completed']);
    }
}
