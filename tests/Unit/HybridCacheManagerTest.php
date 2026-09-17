<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Cache\Cache;
use App\Cache\HybridCacheManager;
use PHPUnit\Framework\TestCase;

final class HybridCacheManagerTest extends TestCase
{
    public function testLruEvictionEnforcesMaxL1Limit(): void
    {
        $l2 = new Cache();
        $cache = new HybridCacheManager($l2, 10);

        for ($i = 1; $i <= 15; $i++) {
            $cache->set("key_{$i}", "val_{$i}", 60);
        }

        $stats = $cache->getStats();
        self::assertLessThanOrEqual(10, $stats['l1_count']);
    }

    public function testHitAndMissStatisticsAreAccurate(): void
    {
        $cache = new HybridCacheManager(new Cache());
        $cache->set('exists', 'value', 60);

        self::assertSame('value', $cache->get('exists'));
        self::assertNull($cache->get('non_existent'));

        $stats = $cache->getStats();
        self::assertSame(1, $stats['hits']);
        self::assertSame(1, $stats['misses']);
        self::assertSame(50.0, $stats['hit_ratio_percent']);

        $cache->resetStats();
        $resetStats = $cache->getStats();
        self::assertSame(0, $resetStats['hits']);
        self::assertSame(0, $resetStats['misses']);
    }

    public function testRememberCachesValueAndAvoidsRedundantCallback(): void
    {
        $cache = new HybridCacheManager(new Cache());
        $cache->clear();
        $key = 'remember_test_' . bin2hex(random_bytes(4));
        $calls = 0;

        $callback = function () use (&$calls): string {
            $calls++;
            return 'computed';
        };

        $result1 = $cache->remember($key, 60, $callback);
        $result2 = $cache->remember($key, 60, $callback);

        self::assertSame('computed', $result1);
        self::assertSame('computed', $result2);
        self::assertSame(1, $calls);
    }

    public function testNegativeCachePreventsStampedeWhenNullReturned(): void
    {
        $cache = new HybridCacheManager(new Cache());
        $key = 'null_test_' . bin2hex(random_bytes(4));
        $calls = 0;

        $callback = function () use (&$calls): ?string {
            $calls++;
            return null;
        };

        $res1 = $cache->remember($key, 60, $callback, true, 30);
        $res2 = $cache->remember($key, 60, $callback, true, 30);

        self::assertNull($res1);
        self::assertNull($res2);
        self::assertSame(1, $calls);
    }

    public function testTagAwareInvalidationOnlyFlushesTaggedKeys(): void
    {
        $cache = new HybridCacheManager(new Cache());
        $cache->tags(['topics'])->set('thread_1', 'val1', 60);
        $cache->set('general_config', 'val2', 60);

        self::assertSame('val1', $cache->get('thread_1'));
        self::assertSame('val2', $cache->get('general_config'));

        $cache->flushTags(['topics']);

        self::assertNull($cache->get('thread_1'));
        self::assertSame('val2', $cache->get('general_config'));
    }

    public function testBatchWarmupPopulatesL1FromLoader(): void
    {
        $cache = new HybridCacheManager(new Cache());
        $warmed = $cache->warmup(['item_1', 'item_2'], static function (array $keys): array {
            return [
                'item_1' => 'val_1',
                'item_2' => 'val_2',
            ];
        });

        self::assertSame(2, $warmed);
        self::assertSame('val_1', $cache->get('item_1'));
        self::assertSame('val_2', $cache->get('item_2'));

        $stats = $cache->getStats();
        self::assertGreaterThan(0, $stats['estimated_l1_bytes']);
    }

    public function testEstimatedMemoryBytesAndStaleHitsInStats(): void
    {
        $cache = new HybridCacheManager(new Cache(), 100, 5);
        $cache->set('k', 'v', 60);

        $stats = $cache->getStats();
        self::assertArrayHasKey('estimated_l1_bytes', $stats);
        self::assertArrayHasKey('stale_hits', $stats);
        self::assertGreaterThan(0, $stats['estimated_l1_bytes']);
        self::assertSame(0, $stats['stale_hits']);
    }

    public function testZeroAndNegativeTtlDeletesItemFromCache(): void
    {
        $cache = new HybridCacheManager(new Cache());
        $cache->set('delete_target', 'hello', 60);
        self::assertSame('hello', $cache->get('delete_target'));

        $cache->set('delete_target', 'hello', 0);
        self::assertNull($cache->get('delete_target'));

        $cache->set('negative_target', 'world', 60);
        self::assertSame('world', $cache->get('negative_target'));

        $cache->set('negative_target', 'world', -10);
        self::assertNull($cache->get('negative_target'));
    }

    public function testSensitiveKeysDoNotServeStaleData(): void
    {
        $cache = new HybridCacheManager(new Cache(), 100, 60);
        $cache->set('user_session_token_123', 'secret_val', 1);

        sleep(2);

        self::assertNull($cache->get('user_session_token_123'));
    }

    public function testRemainingTtlPropagatesFromL2ToL1(): void
    {
        $l2 = new Cache();
        $l2->set('short_lived_key', 'short_val', 2);

        $cache = new HybridCacheManager($l2);
        self::assertSame('short_val', $cache->get('short_lived_key'));

        sleep(3);

        self::assertNull($cache->get('short_lived_key'));
    }
}
