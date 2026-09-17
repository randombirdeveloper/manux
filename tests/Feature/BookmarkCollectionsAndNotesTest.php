<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Database\Connection;
use App\Database\EntityManager;
use App\Domain\Entities\Category;
use App\Domain\Entities\Thread;
use App\Domain\Entities\User;
use App\Http\Controllers\Api\V1\BookmarkCollectionApiController;
use App\Http\Psr7Request;
use App\Infrastructure\Persistence\DatabaseBookmarkCollectionRepository;
use App\Infrastructure\Persistence\DatabaseCommunityFeatureRepository;
use PHPUnit\Framework\TestCase;

final class BookmarkCollectionsAndNotesTest extends TestCase
{
    private Connection $connection;
    private EntityManager $em;
    private DatabaseCommunityFeatureRepository $featureRepo;
    private DatabaseBookmarkCollectionRepository $repo;
    private BookmarkCollectionApiController $controller;

    protected function setUp(): void
    {
        $this->connection = new Connection();
        $this->em = new EntityManager($this->connection);
        $this->featureRepo = new DatabaseCommunityFeatureRepository($this->connection);
        $this->repo = new DatabaseBookmarkCollectionRepository($this->connection);
        $this->controller = new BookmarkCollectionApiController($this->repo, $this->featureRepo);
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
        $cat->id = 7002;
        $cat->name = 'Bookmark Cat';
        $cat->slug = 'bookmark-cat-' . $id;
        $cat->tenant_id = (int)$tenantId;
        $this->em->save($cat);

        $thread = new Thread();
        $thread->id = $id;
        $thread->user_id = $authorId;
        $thread->category_id = $cat->id;
        $thread->title = $title;
        $thread->slug = 'thread-bm-' . $id;
        $thread->created_at = date('Y-m-d H:i:s');
        $thread->updated_at = date('Y-m-d H:i:s');
        $this->em->save($thread);
        return $thread;
    }

    public function testBookmarkCollectionsDisabledByDefaultAndReturns403(): void
    {
        $user = $this->createTestUser(501, 'user501', '70');

        $request = (new Psr7Request('GET', '/api/v1/collections'))
            ->withAttribute('tenant_id', '70')
            ->withAttribute('auth_user_id', $user->id);

        $response = $this->controller->index($request);
        self::assertSame(403, $response->getStatusCode());

        $payload = json_decode((string)$response->getBody(), true);
        self::assertFalse($payload['success']);
        self::assertSame('feature_disabled', $payload['error']);
    }

    public function testBookmarkCollectionCrudAndItems(): void
    {
        $tenantId = '80';
        $this->featureRepo->setFeature('bookmark_collections', true, $tenantId);
        $user = $this->createTestUser(502, 'user502', $tenantId);
        $thread = $this->createTestThread(901, $user->id, 'Interesting Thread', $tenantId);

        $createReq = (new Psr7Request('POST', '/api/v1/collections'))
            ->withAttribute('tenant_id', $tenantId)
            ->withAttribute('auth_user_id', $user->id)
            ->withParsedBody(['name' => 'Research Papers']);

        $createResp = $this->controller->store($createReq);
        self::assertSame(201, $createResp->getStatusCode());
        $createPayload = json_decode((string)$createResp->getBody(), true);
        self::assertTrue($createPayload['success']);
        $colId = (int)$createPayload['data']['id'];

        $listReq = (new Psr7Request('GET', '/api/v1/collections'))
            ->withAttribute('tenant_id', $tenantId)
            ->withAttribute('auth_user_id', $user->id);
        $listResp = $this->controller->index($listReq);
        self::assertSame(200, $listResp->getStatusCode());
        $listPayload = json_decode((string)$listResp->getBody(), true);
        self::assertCount(1, $listPayload['data']);
        self::assertSame('Research Papers', $listPayload['data'][0]['name']);

        $updateReq = (new Psr7Request('PUT', "/api/v1/collections/{$colId}"))
            ->withAttribute('tenant_id', $tenantId)
            ->withAttribute('auth_user_id', $user->id)
            ->withParsedBody(['name' => 'AI Papers']);
        $updateResp = $this->controller->update($updateReq, $colId);
        self::assertSame(200, $updateResp->getStatusCode());
        $updatePayload = json_decode((string)$updateResp->getBody(), true);
        self::assertSame('AI Papers', $updatePayload['data']['name']);

        $addItemReq = (new Psr7Request('POST', "/api/v1/collections/{$colId}/items"))
            ->withAttribute('tenant_id', $tenantId)
            ->withAttribute('auth_user_id', $user->id)
            ->withParsedBody(['thread_id' => $thread->id]);
        $addItemResp = $this->controller->addItem($addItemReq, $colId);
        self::assertSame(200, $addItemResp->getStatusCode());

        $showReq = (new Psr7Request('GET', "/api/v1/collections/{$colId}"))
            ->withAttribute('tenant_id', $tenantId)
            ->withAttribute('auth_user_id', $user->id);
        $showResp = $this->controller->show($showReq, $colId);
        self::assertSame(200, $showResp->getStatusCode());
        $showPayload = json_decode((string)$showResp->getBody(), true);
        self::assertCount(1, $showPayload['data']['items']);
        self::assertSame($thread->id, (int)$showPayload['data']['items'][0]['thread_id']);

        $removeItemReq = (new Psr7Request('DELETE', "/api/v1/collections/{$colId}/items/{$thread->id}"))
            ->withAttribute('tenant_id', $tenantId)
            ->withAttribute('auth_user_id', $user->id);
        $removeItemResp = $this->controller->removeItem($removeItemReq, $colId, $thread->id);
        self::assertSame(200, $removeItemResp->getStatusCode());

        $deleteReq = (new Psr7Request('DELETE', "/api/v1/collections/{$colId}"))
            ->withAttribute('tenant_id', $tenantId)
            ->withAttribute('auth_user_id', $user->id);
        $deleteResp = $this->controller->destroy($deleteReq, $colId);
        self::assertSame(200, $deleteResp->getStatusCode());
    }

    public function testPrivateNoteConcurrencyAndValidation(): void
    {
        $tenantId = '90';
        $this->featureRepo->setFeature('bookmark_collections', true, $tenantId);
        $user = $this->createTestUser(503, 'user503', $tenantId);
        $thread = $this->createTestThread(902, $user->id, 'Architecture Thread', $tenantId);

        $emptyReq = (new Psr7Request('POST', "/api/v1/threads/{$thread->id}/notes"))
            ->withAttribute('tenant_id', $tenantId)
            ->withAttribute('auth_user_id', $user->id)
            ->withParsedBody(['note' => '']);
        $emptyResp = $this->controller->saveNote($emptyReq, $thread->id);
        self::assertSame(422, $emptyResp->getStatusCode());

        $saveReq1 = (new Psr7Request('POST', "/api/v1/threads/{$thread->id}/notes"))
            ->withAttribute('tenant_id', $tenantId)
            ->withAttribute('auth_user_id', $user->id)
            ->withParsedBody(['note' => 'Remember to check section 3']);
        $saveResp1 = $this->controller->saveNote($saveReq1, $thread->id);
        self::assertSame(200, $saveResp1->getStatusCode());
        $payload1 = json_decode((string)$saveResp1->getBody(), true);
        self::assertTrue($payload1['success']);
        self::assertSame(1, (int)$payload1['data']['revision']);

        $saveReq2 = (new Psr7Request('POST', "/api/v1/threads/{$thread->id}/notes"))
            ->withAttribute('tenant_id', $tenantId)
            ->withAttribute('auth_user_id', $user->id)
            ->withParsedBody([
                'note' => 'Remember to check section 3 and benchmark results',
                'revision' => 1,
            ]);
        $saveResp2 = $this->controller->saveNote($saveReq2, $thread->id);
        self::assertSame(200, $saveResp2->getStatusCode());
        $payload2 = json_decode((string)$saveResp2->getBody(), true);
        self::assertSame(2, (int)$payload2['data']['revision']);

        $conflictReq = (new Psr7Request('POST', "/api/v1/threads/{$thread->id}/notes"))
            ->withAttribute('tenant_id', $tenantId)
            ->withAttribute('auth_user_id', $user->id)
            ->withParsedBody([
                'note' => 'Stale update text',
                'revision' => 1,
            ]);
        $conflictResp = $this->controller->saveNote($conflictReq, $thread->id);
        self::assertSame(409, $conflictResp->getStatusCode());
        $conflictPayload = json_decode((string)$conflictResp->getBody(), true);
        self::assertFalse($conflictPayload['success']);
        self::assertSame('revision_conflict', $conflictPayload['error']);
        self::assertSame(2, (int)$conflictPayload['data']['current_note']['revision']);

        $getReq = (new Psr7Request('GET', "/api/v1/threads/{$thread->id}/notes"))
            ->withAttribute('tenant_id', $tenantId)
            ->withAttribute('auth_user_id', $user->id);
        $getResp = $this->controller->getNote($getReq, $thread->id);
        self::assertSame(200, $getResp->getStatusCode());
        $getPayload = json_decode((string)$getResp->getBody(), true);
        self::assertSame('Remember to check section 3 and benchmark results', $getPayload['data']['note']);
        self::assertSame(2, (int)$getPayload['data']['revision']);
    }
}
