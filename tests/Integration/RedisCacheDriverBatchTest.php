<?php

declare(strict_types=1);

namespace Tests\Integration;

use Manux\Extension\RedisInfrastructure\RedisCacheDriver;
use PHPUnit\Framework\TestCase;

final class RedisCacheDriverBatchTest extends TestCase
{
    public function testFallbackBatchMethodsReturnExpectedShapes(): void
    {
        $driver = new RedisCacheDriver(['host' => '127.0.0.1', 'port' => 63999]);

        $emptyGet = $driver->getMultiple([]);
        self::assertSame([], $emptyGet);

        $multiGet = $driver->getMultiple(['alpha', 'beta'], 'fallback');
        self::assertSame(['alpha' => 'fallback', 'beta' => 'fallback'], $multiGet);

        $setMulti = $driver->setMultiple(['k1' => 'v1', 'k2' => 'v2']);
        self::assertTrue($setMulti);

        $setMultiTtl = $driver->setMultiple(['k3' => 'v3'], 60);
        self::assertTrue($setMultiTtl);

        $delMulti = $driver->deleteMultiple(['k1', 'k2']);
        self::assertTrue($delMulti);

        $delEmpty = $driver->deleteMultiple([]);
        self::assertTrue($delEmpty);
    }

    public function testPingAndReconnectOnDisconnectedDriver(): void
    {
        $driver = new RedisCacheDriver(['host' => '127.0.0.1', 'port' => 63999]);
        self::assertFalse($driver->ping());
        self::assertFalse($driver->reconnect());
    }
}
