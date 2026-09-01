<?php

declare(strict_types=1);

namespace Tests\Unit\Cache;

use PHPUnit\Framework\TestCase;
use App\Cache\Cache;
use App\Cache\MemcachedCacheDriver;
use App\Cache\Psr6CachePool;
use App\Cache\Psr6CacheItem;

class Psr6AndMemcachedCacheTest extends TestCase
{
    public function testMemcachedCacheDriverFallbackWhenNotAvailable(): void
    {
        $driver = new MemcachedCacheDriver(['host' => '127.0.0.1', 'port' => 11211]);
        $this->assertNull($driver->get('non_existent_key'));
        $this->assertFalse($driver->has('non_existent_key'));
    }

    public function testPsr6CachePoolBasicOperations(): void
    {
        $simpleCache = new Cache(sys_get_temp_dir() . '/psr6_test_' . uniqid());
        $pool = new Psr6CachePool($simpleCache);

        $item = $pool->getItem('test_psr6');
        $this->assertFalse($item->isHit());
        $this->assertEquals('test_psr6', $item->getKey());

        $item->set('psr6_val');
        $item->expiresAfter(3600);
        $pool->save($item);

        $fetched = $pool->getItem('test_psr6');
        $this->assertTrue($fetched->isHit());
        $this->assertEquals('psr6_val', $fetched->get());

        $pool->deleteItem('test_psr6');
        $deleted = $pool->getItem('test_psr6');
        $this->assertFalse($deleted->isHit());

        $simpleCache->clear();
    }

    public function testPsr6DeferredCommit(): void
    {
        $simpleCache = new Cache(sys_get_temp_dir() . '/psr6_deferred_' . uniqid());
        $pool = new Psr6CachePool($simpleCache);

        $item1 = new Psr6CacheItem('key1', 'val1', true);
        $item2 = new Psr6CacheItem('key2', 'val2', true);

        $pool->saveDeferred($item1);
        $pool->saveDeferred($item2);

        $this->assertTrue($pool->hasItem('key1'));
        $this->assertTrue($pool->hasItem('key2'));

        $pool->commit();

        $fetched = $pool->getItem('key1');
        $this->assertTrue($fetched->isHit());
        $this->assertEquals('val1', $fetched->get());

        $pool->clear();
    }
}
