<?php

declare(strict_types=1);

namespace Tests\Unit\Plugins\LiveInteractions;

use App\Plugins\LiveInteractionsPlugin\Controllers\LiveInteractionsController;
use App\Plugins\LiveInteractionsPlugin\LiveTopicRegistry;
use App\Realtime\BroadcastManager;
use PHPUnit\Framework\TestCase;
use Tests\Support\FakeBroadcastPublisher;
use Tests\Support\RouteFixtureFactory;

final class LiveInteractionsTest extends TestCase
{
    private FakeBroadcastPublisher $publisher;
    private BroadcastManager $broadcasts;
    private LiveTopicRegistry $topics;
    private LiveInteractionsController $controller;

    protected function setUp(): void
    {
        $this->publisher = new FakeBroadcastPublisher();
        $this->broadcasts = new BroadcastManager($this->publisher);
        $this->topics = new LiveTopicRegistry('https://hub.example.com');
        $this->controller = new LiveInteractionsController($this->broadcasts, $this->topics);

        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $_SESSION['user_id'] = 42;
        $_SESSION['username'] = 'alice';
    }

    protected function tearDown(): void
    {
        $_SESSION = [];
    }

    public function testMercureTopicRegistryFormatsThreadAndUserTopics(): void
    {
        self::assertSame('https://hub.example.com/realtime/threads/10/typing', $this->topics->thread(10, 'typing'));
        self::assertSame('https://hub.example.com/realtime/threads/10/presence', $this->topics->thread(10, 'presence'));
        self::assertSame('https://hub.example.com/realtime/threads/10/votes', $this->topics->thread(10, 'votes'));
        self::assertSame('https://hub.example.com/realtime/threads/10/safename', $this->topics->thread(10, 'safe/name!#'));
        self::assertSame('https://hub.example.com/realtime/users/42/notifications', $this->topics->user(42));
    }

    public function testTypingEndpointPublishesEventToTopic(): void
    {
        $request = RouteFixtureFactory::createRequest('POST', route_path('api.v1.post.threads.id.typing', ['id' => 5]), [], [], [], 42);

        $response = $this->controller->typing($request, 5);

        self::assertSame(200, $response->getStatusCode());
        $payload = json_decode((string)$response->getBody(), true);
        self::assertTrue($payload['success']);
        self::assertTrue($payload['data']['published']);
        self::assertSame('https://hub.example.com/realtime/threads/5/typing', $payload['data']['topic']);

        self::assertSame(1, $this->publisher->count());
        $event = $this->publisher->published[0];
        self::assertSame('https://hub.example.com/realtime/threads/5/typing', $event['topic']);
        self::assertSame('typing', $event['data']['event']);
        self::assertSame(5, $event['data']['thread_id']);
        self::assertSame(42, $event['data']['user_id']);
    }

    public function testPresenceAndLeaveEndpointsTrackMembersAndPublish(): void
    {
        $joinRequest = RouteFixtureFactory::createRequest('POST', route_path('api.v1.delete.threads.id.presence', ['id' => 7]), [], [], [], 42);
        $joinResponse = $this->controller->presence($joinRequest, 7);

        self::assertSame(200, $joinResponse->getStatusCode());
        $joinData = json_decode((string)$joinResponse->getBody(), true);
        self::assertTrue($joinData['success']);
        self::assertSame('https://hub.example.com/realtime/threads/7/presence', $joinData['data']['topic']);
        self::assertArrayHasKey('members', $joinData['data']);

        $leaveRequest = RouteFixtureFactory::createRequest('DELETE', route_path('api.v1.delete.threads.id.presence', ['id' => 7]), [], [], [], 42);
        $leaveResponse = $this->controller->leave($leaveRequest, 7);

        self::assertSame(200, $leaveResponse->getStatusCode());
        $leaveData = json_decode((string)$leaveResponse->getBody(), true);
        self::assertTrue($leaveData['success']);
        self::assertSame('https://hub.example.com/realtime/threads/7/presence', $leaveData['data']['topic']);

        self::assertGreaterThanOrEqual(2, $this->publisher->count());
    }

    public function testVoteEndpointPublishesScoreUpdate(): void
    {
        $request = RouteFixtureFactory::createRequest('POST', route_path('api.v1.post.threads.id.live_vote', ['id' => 12]), [], [
            'post_id' => 99,
            'score' => 15,
        ], [], 42);

        $response = $this->controller->vote($request, 12);

        self::assertSame(200, $response->getStatusCode());
        $payload = json_decode((string)$response->getBody(), true);
        self::assertTrue($payload['success']);
        self::assertTrue($payload['data']['published']);
        self::assertSame('https://hub.example.com/realtime/threads/12/votes', $payload['data']['topic']);

        $last = $this->publisher->published[count($this->publisher->published) - 1];
        self::assertSame('https://hub.example.com/realtime/threads/12/votes', $last['topic']);
        self::assertSame('vote_updated', $last['data']['event']);
        self::assertSame(12, $last['data']['thread_id']);
        self::assertSame(99, $last['data']['post_id']);
        self::assertSame(15, $last['data']['score']);
    }
}
