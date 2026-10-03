<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Cache\Cache;
use PHPUnit\Framework\TestCase;

class CacheSystemTest extends TestCase
{
    private string $storageDir;
    private Cache $cache;

    protected function setUp(): void
    {
        parent::setUp();
        $this->storageDir = sys_get_temp_dir() . '/test_cache_' . uniqid();
        $this->cache = new Cache($this->storageDir);
    }

    protected function tearDown(): void
    {
        $this->cache->clear();
        if (is_dir($this->storageDir)) {
            @rmdir($this->storageDir);
        }
        parent::tearDown();
    }

    public function testSetAndGetCache(): void
    {
        $result = $this->cache->set('test_key', 'test_value', 3600);
        $this->assertTrue($result);
        $this->assertEquals('test_value', $this->cache->get('test_key'));
    }

    public function testCacheExpiration(): void
    {
        $this->cache->set('expire_key', 'expire_value', 1);
        $this->assertEquals('expire_value', $this->cache->get('expire_key'));
        sleep(2);
        $this->assertNull($this->cache->get('expire_key'));
    }

    public function testTaggedCacheFlush(): void
    {
        $taggedCache = $this->cache->tags(['user', 'profile']);
        $taggedCache->set('user_123', ['name' => 'Alice'], 3600);
        $this->assertEquals(['name' => 'Alice'], $this->cache->get('user_123'));
        $this->cache->flushTags(['user']);
        $this->assertNull($this->cache->get('user_123'));
    }

    public function testRememberClosure(): void
    {
        $callCount = 0;
        $callback = function () use (&$callCount) {
            $callCount++;
            return 'computed_val';
        };

        $val1 = $this->cache->remember('remember_key', 3600, $callback);
        $val2 = $this->cache->remember('remember_key', 3600, $callback);

        $this->assertEquals('computed_val', $val1);
        $this->assertEquals('computed_val', $val2);
        $this->assertEquals(1, $callCount);
    }

    public function testDefaultCacheUsesIsolatedTestDirectory(): void
    {
        $cache = new Cache();
        $property = new \ReflectionProperty(Cache::class, 'storageDir');

        $this->assertSame((string)$_ENV['TEST_CACHE_DIRECTORY'], $property->getValue($cache));
        $this->assertNotSame(\App\Core\Path::storage('cache'), $property->getValue($cache));
    }
}
