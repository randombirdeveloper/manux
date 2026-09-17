<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Database\Connection;
use App\Database\EntityManager;
use App\Domain\Entities\Category;
use App\Domain\Entities\Thread;
use App\Domain\Entities\User;
use App\Http\Controllers\Api\V1\SavedSearchApiController;
use App\Http\Psr7Request;
use App\Infrastructure\Persistence\DatabaseCommunityFeatureRepository;
use App\Infrastructure\Persistence\DatabaseSavedSearchRepository;
use App\Modules\Discovery\Application\Service\SavedSearchScannerService;
use PDO;
use PHPUnit\Framework\TestCase;

final class SavedSearchesAndScannerTest extends TestCase
{
    private Connection $connection;
    private EntityManager $em;
    private DatabaseCommunityFeatureRepository $featureRepo;
    private DatabaseSavedSearchRepository $repo;
    private SavedSearchScannerService $scanner;
    private SavedSearchApiController $controller;

    protected function setUp(): void
    {
        $this->connection = new Connection();
        $this->em = new EntityManager($this->connection);
        $this->featureRepo = new DatabaseCommunityFeatureRepository($this->connection);
        $this->repo = new DatabaseSavedSearchRepository($this->connection);
        $this->scanner = new SavedSearchScannerService($this->connection, $this->repo, $this->featureRepo);
        $this->controller = new SavedSearchApiController($this->repo, $this->featureRepo);
    }

    private function createTestUser(int $id, string $username, string $tenantId = '1'): User
    {
        $user = new User();
        $user->id = $id;
        $user->username = $username;
        $user->email = "{$username}@example.com";
        $user->password_hash = 'secret_hash';
        $user->tenant_id = $tenantId;
        $user->role = 'member';
        $this->em->save($user);
        return $user;
    }

    private function createTestThread(int $id, int $authorId, string $title, string $tenantId = '1'): Thread
    {
        $cat = new Category();
        $cat->id = 7003;
        $cat->name = 'Tech Discussions';
        $cat->slug = 'tech-discussions-' . $id;
        $cat->tenant_id = (int)$tenantId;
        $this->em->save($cat);

        $thread = new Thread();
        $thread->id = $id;
        $thread->user_id = $authorId;
        $thread->category_id = $cat->id;
        $thread->title = $title;
        $thread->slug = 'thread-tech-' . $id;
        $thread->created_at = date('Y-m-d H:i:s');
        $thread->updated_at = date('Y-m-d H:i:s');
        $this->em->save($thread);
        return $thread;
    }

    public function testSavedSearchesDisabledByDefaultAndReturns403(): void
    {
        $user = $this->createTestUser(601, 'user601', '110');

        $request = (new Psr7Request('GET', '/api/v1/saved-searches'))
            ->withAttribute('tenant_id', '110')
            ->withAttribute('auth_user_id', $user->id);

        $response = $this->controller->index($request);
        self::assertSame(403, $response->getStatusCode());

        $payload = json_decode((string)$response->getBody(), true);
        self::assertFalse($payload['success']);
        self::assertSame('feature_disabled', $payload['error']);
    }

    public function testSavedSearchCrudAndRevisionConcurrency(): void
    {
        $tenantId = '120';
        $this->featureRepo->setFeature('saved_searches', true, $tenantId);
        $user = $this->createTestUser(602, 'user602', $tenantId);

        $createReq = (new Psr7Request('POST', '/api/v1/saved-searches'))
            ->withAttribute('tenant_id', $tenantId)
            ->withAttribute('auth_user_id', $user->id)
            ->withParsedBody([
                'name' => 'Kubernetes Alerts',
                'criteria' => ['q' => 'Kubernetes', 'category_id' => 7003],
                'notify_in_app' => true,
            ]);

        $createResp = $this->controller->store($createReq);
        self::assertSame(201, $createResp->getStatusCode());
        $createPayload = json_decode((string)$createResp->getBody(), true);
        self::assertTrue($createPayload['success']);
        $searchId = (int)$createPayload['data']['id'];

        $listReq = (new Psr7Request('GET', '/api/v1/saved-searches'))
            ->withAttribute('tenant_id', $tenantId)
            ->withAttribute('auth_user_id', $user->id);
        $listResp = $this->controller->index($listReq);
        self::assertSame(200, $listResp->getStatusCode());
        $listPayload = json_decode((string)$listResp->getBody(), true);
        self::assertCount(1, $listPayload['data']);
        self::assertSame('Kubernetes Alerts', $listPayload['data'][0]['name']);

        $updateReq = (new Psr7Request('PUT', "/api/v1/saved-searches/{$searchId}"))
            ->withAttribute('tenant_id', $tenantId)
            ->withAttribute('auth_user_id', $user->id)
            ->withParsedBody([
                'name' => 'K8s Cluster Alerts',
                'revision' => 1,
            ]);
        $updateResp = $this->controller->update($updateReq, $searchId);
        self::assertSame(200, $updateResp->getStatusCode());
        $updatePayload = json_decode((string)$updateResp->getBody(), true);
        self::assertSame('K8s Cluster Alerts', $updatePayload['data']['name']);
        self::assertSame(2, (int)$updatePayload['data']['revision']);

        $conflictReq = (new Psr7Request('PUT', "/api/v1/saved-searches/{$searchId}"))
            ->withAttribute('tenant_id', $tenantId)
            ->withAttribute('auth_user_id', $user->id)
            ->withParsedBody([
                'name' => 'Stale Name',
                'revision' => 1,
            ]);
        $conflictResp = $this->controller->update($conflictReq, $searchId);
        self::assertSame(409, $conflictResp->getStatusCode());
        $conflictPayload = json_decode((string)$conflictResp->getBody(), true);
        self::assertFalse($conflictPayload['success']);
        self::assertSame('revision_conflict', $conflictPayload['error']);
        self::assertSame(2, (int)$conflictPayload['data']['current_search']['revision']);

        $deleteReq = (new Psr7Request('DELETE', "/api/v1/saved-searches/{$searchId}"))
            ->withAttribute('tenant_id', $tenantId)
            ->withAttribute('auth_user_id', $user->id);
        $deleteResp = $this->controller->destroy($deleteReq, $searchId);
        self::assertSame(200, $deleteResp->getStatusCode());
    }

    public function testScannerMatchesNewThreadsAndDispatchesNotification(): void
    {
        $tenantId = '130';
        $this->featureRepo->setFeature('saved_searches', true, $tenantId);
        $user = $this->createTestUser(603, 'user603', $tenantId);
        $author = $this->createTestUser(604, 'author604', $tenantId);

        $createReq = (new Psr7Request('POST', '/api/v1/saved-searches'))
            ->withAttribute('tenant_id', $tenantId)
            ->withAttribute('auth_user_id', $user->id)
            ->withParsedBody([
                'name' => 'Docker Topics',
                'criteria' => ['q' => 'Docker'],
                'notify_in_app' => true,
            ]);
        $createResp = $this->controller->store($createReq);
        self::assertSame(201, $createResp->getStatusCode());
        $createPayload = json_decode((string)$createResp->getBody(), true);
        $searchId = (int)$createPayload['data']['id'];

        $thread1 = $this->createTestThread(951, $author->id, 'How to use Docker Compose in Production', $tenantId);
        $thread2 = $this->createTestThread(952, $author->id, 'Postgres Performance Tuning', $tenantId);

        $matched = $this->scanner->scanTenant($tenantId);
        self::assertSame(1, $matched);

        $showReq = (new Psr7Request('GET', "/api/v1/saved-searches/{$searchId}"))
            ->withAttribute('tenant_id', $tenantId)
            ->withAttribute('auth_user_id', $user->id);
        $showResp = $this->controller->show($showReq, $searchId);
        self::assertSame(200, $showResp->getStatusCode());
        $showPayload = json_decode((string)$showResp->getBody(), true);
        self::assertCount(1, $showPayload['data']['matches']);
        self::assertSame($thread1->id, (int)$showPayload['data']['matches'][0]['result_id']);

        $pdo = $this->connection->getPdo();
        $notifStmt = $pdo->prepare('SELECT COUNT(*) FROM notifications WHERE user_id = :uid AND type = \'saved_search_match\'');
        $notifStmt->execute([':uid' => $user->id]);
        self::assertGreaterThanOrEqual(1, (int)$notifStmt->fetchColumn());

        $secondScan = $this->scanner->scanTenant($tenantId);
        self::assertSame(0, $secondScan);
    }
}
