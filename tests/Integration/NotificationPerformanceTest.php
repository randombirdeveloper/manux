<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Domain\Entities\NotificationEntity;
use App\Http\Controllers\Api\V1\NotificationApiController;
use App\Http\Psr7Request;
use App\I18n\Translator;
use App\Infrastructure\Persistence\EntityManagerNotificationRepository;
use PHPUnit\Framework\TestCase;
use Tests\Support\FakeEntityStore;

final class NotificationPerformanceTest extends TestCase
{
    private FakeEntityStore $em;
    private EntityManagerNotificationRepository $repo;
    private NotificationApiController $controller;

    protected function setUp(): void
    {
        parent::setUp();
        $this->em = new FakeEntityStore();
        $this->repo = new EntityManagerNotificationRepository($this->em);
        $this->controller = new NotificationApiController($this->repo, new Translator());
    }

    public function testCountUnreadByUserDelegation(): void
    {
        $userId = 101;

        $n1 = new NotificationEntity();
        $n1->id = 1;
        $n1->user_id = $userId;
        $n1->type = 'reply';
        $n1->data = json_encode(['message' => 'Unread 1']);
        $n1->read_at = null;
        $n1->created_at = '2026-09-12 10:00:00';
        $this->em->save($n1);

        $n2 = new NotificationEntity();
        $n2->id = 2;
        $n2->user_id = $userId;
        $n2->type = 'mention';
        $n2->data = json_encode(['message' => 'Read']);
        $n2->read_at = '2026-09-12 10:05:00';
        $n2->created_at = '2026-09-12 10:01:00';
        $this->em->save($n2);

        $n3 = new NotificationEntity();
        $n3->id = 3;
        $n3->user_id = $userId;
        $n3->type = 'system';
        $n3->data = json_encode(['message' => 'Unread 2']);
        $n3->read_at = null;
        $n3->created_at = '2026-09-12 10:02:00';
        $this->em->save($n3);

        $this->assertSame(2, $this->repo->countUnreadByUser($userId));

        $req = (new Psr7Request('GET', route_path('api.v1.get.notifications.unread_count')))->withAttribute('auth_user_id', $userId);
        $resp = $this->controller->unreadCount($req);
        $data = json_decode((string)$resp->getBody(), true);
        $this->assertSame(200, $resp->getStatusCode());
        $this->assertSame(2, $data['data']['unread_count']);
    }

    public function testFindUnreadByUserOrderAndLimit(): void
    {
        $userId = 202;

        for ($i = 1; $i <= 5; $i++) {
            $n = new NotificationEntity();
            $n->id = $i;
            $n->user_id = $userId;
            $n->type = 'reply';
            $n->data = json_encode(['message' => 'Msg ' . $i]);
            $n->read_at = ($i % 2 === 0) ? '2026-09-12 10:00:00' : null;
            $n->created_at = sprintf('2026-09-12 10:0%d:00', $i);
            $this->em->save($n);
        }

        $unread = $this->repo->findUnreadByUser($userId, 10);
        $this->assertCount(3, $unread);

        $unreadOnlyReq = (new Psr7Request('GET', route_path('api.v1.get.notifications') . '?unread_only=1', [], '', ['unread_only' => '1']))
            ->withAttribute('auth_user_id', $userId);
        $unreadResp = $this->controller->index($unreadOnlyReq);
        $this->assertSame(200, $unreadResp->getStatusCode());
        $items = json_decode((string)$unreadResp->getBody(), true)['data'];
        $this->assertCount(3, $items);
        foreach ($items as $item) {
            $this->assertTrue($item['unread']);
        }
    }

    public function testSinceIdDiffPolling(): void
    {
        $userId = 303;

        for ($i = 1; $i <= 4; $i++) {
            $n = new NotificationEntity();
            $n->id = $i;
            $n->user_id = $userId;
            $n->type = 'reply';
            $n->data = json_encode(['message' => 'Msg ' . $i]);
            $n->read_at = null;
            $n->created_at = sprintf('2026-09-12 10:0%d:00', $i);
            $this->em->save($n);
        }

        $diffReq = (new Psr7Request('GET', route_path('api.v1.get.notifications') . '?since_id=2', [], '', ['since_id' => '2']))
            ->withAttribute('auth_user_id', $userId);
        $diffResp = $this->controller->index($diffReq);
        $this->assertSame(200, $diffResp->getStatusCode());
        $diffData = json_decode((string)$diffResp->getBody(), true)['data'];

        $this->assertCount(2, $diffData);
        $this->assertSame(4, $diffData[0]['id']);
        $this->assertSame(3, $diffData[1]['id']);
    }
}
