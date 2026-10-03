<?php

declare(strict_types=1);

namespace Tests\Unit\Cache;

use App\Cache\ProbabilisticExpirationManager;
use PHPUnit\Framework\TestCase;
use Psr\SimpleCache\CacheInterface;

final class ProbabilisticExpirationManagerTest extends TestCase
{
    public function testComputesAndStoresValueWhenCacheEmpty(): void
    {
        $storage = [];
        $cache = $this->createMock(CacheInterface::class);
        $cache->method('get')->willReturnCallback(function (string $key) use (&$storage) {
            return $storage[$key] ?? null;
        });
        $cache->method('set')->willReturnCallback(function (string $key, mixed $val) use (&$storage) {
            $storage[$key] = $val;
            return true;
        });

        $manager = new ProbabilisticExpirationManager($cache);
        $executed = 0;
        $result = $manager->remember('test_key', 60, function () use (&$executed) {
            $executed++;
            return 'computed_result';
        });

        $this->assertSame('computed_result', $result);
        $this->assertSame(1, $executed);
        $this->assertSame('computed_result', $storage['test_key']);
    }

    public function testServesCachedValueWithoutRecomputingWhenFresh(): void
    {
        $storage = [
            'fresh_key' => 'fresh_value',
            '_xfetch_meta_fresh_key' => [
                'delta' => 0.05,
                'expiry' => time() + 3600,
            ],
        ];

        $cache = $this->createMock(CacheInterface::class);
        $cache->method('get')->willReturnCallback(function (string $key) use (&$storage) {
            return $storage[$key] ?? null;
        });

        $manager = new ProbabilisticExpirationManager($cache, 1.0);
        $executed = 0;
        $result = $manager->remember('fresh_key', 3600, function () use (&$executed) {
            $executed++;
            return 'recomputed_value';
        });

        $this->assertSame('fresh_value', $result);
        $this->assertSame(0, $executed);
    }
}
