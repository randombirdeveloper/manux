<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Cache\Cache;
use App\Notifications\WebPushDispatcher;
use PHPUnit\Framework\TestCase;

class PushNotificationTest extends TestCase
{
    private string $storageDir;
    private Cache $cache;
    private WebPushDispatcher $dispatcher;

    protected function setUp(): void
    {
        parent::setUp();
        $this->storageDir = sys_get_temp_dir() . '/test_push_' . uniqid();
        $this->cache = new Cache($this->storageDir);
        $this->dispatcher = new WebPushDispatcher($this->cache);
    }

    protected function tearDown(): void
    {
        $this->cache->clear();
        if (is_dir($this->storageDir)) {
            @rmdir($this->storageDir);
        }
        parent::tearDown();
    }

    public function testSubscribeAndUnsubscribe(): void
    {
        $sub = $this->dispatcher->subscribe(1, 'https://push.example.com/sub/123', 'p256key', 'authkey');
        $this->assertEquals(1, $sub['user_id']);
        $this->assertEquals('https://push.example.com/sub/123', $sub['endpoint']);

        $unsubResult = $this->dispatcher->unsubscribe(1, 'https://push.example.com/sub/123');
        $this->assertTrue($unsubResult);
    }

    public function testSendNotificationQueue(): void
    {
        $result = $this->dispatcher->sendNotification(1, 'Welcome', 'Hello world', '/logo.png', '/forum');
        $this->assertTrue($result);

        $queue = $this->cache->get('push_queue_1');
        $this->assertIsArray($queue);
        $this->assertCount(1, $queue);
        $this->assertEquals('Welcome', $queue[0]['title']);
    }
}
