<?php

declare(strict_types=1);

namespace Tests\Unit\Services;

use App\Services\ThreadPresenceService;
use PHPUnit\Framework\TestCase;
use Psr\SimpleCache\CacheInterface;

final class ThreadPresenceServiceTest extends TestCase
{
    public function testPingAndGetViewers(): void
    {
        $cache = $this->createMock(CacheInterface::class);
        $stored = [];

        $cache->method('get')->willReturnCallback(function (string $key) use (&$stored) {
            return $stored[$key] ?? null;
        });

        $cache->method('set')->willReturnCallback(function (string $key, $value) use (&$stored) {
            $stored[$key] = $value;
            return true;
        });

        $service = new ThreadPresenceService($cache);

        $result1 = $service->ping(42, 1, 'Alice', '/avatars/1.jpg');
        $this->assertSame(1, $result1['count']);
        $this->assertCount(1, $result1['viewers']);
        $this->assertSame('Alice', $result1['viewers'][0]['username']);

        $result2 = $service->ping(42, 2, 'Bob', '/avatars/2.jpg');
        $this->assertSame(2, $result2['count']);

        $viewers = $service->getViewers(42);
        $this->assertSame(2, $viewers['count']);

        $service->leave(42, 1);
        $afterLeave = $service->getViewers(42);
        $this->assertSame(1, $afterLeave['count']);
        $this->assertSame('Bob', $afterLeave['viewers'][0]['username']);
    }
}
