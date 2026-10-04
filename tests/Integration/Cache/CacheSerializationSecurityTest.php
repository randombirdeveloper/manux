<?php

declare(strict_types=1);

namespace Tests\Integration\Cache;

use App\Cache\Cache;
use Manux\Extension\RedisInfrastructure\RedisSerializer;
use PHPUnit\Framework\TestCase;

final class VulnerableCanaryClass
{
    public string $payload = 'active';
}

final class CacheSerializationSecurityTest extends TestCase
{
    private string $tempCacheDir;

    protected function setUp(): void
    {
        parent::setUp();
        $this->tempCacheDir = sys_get_temp_dir() . '/forumm_cache_sec_test_' . bin2hex(random_bytes(8));
        @mkdir($this->tempCacheDir, 0755, true);
    }

    protected function tearDown(): void
    {
        if (is_dir($this->tempCacheDir)) {
            $files = glob($this->tempCacheDir . '/*');
            if (is_array($files)) {
                foreach ($files as $f) {
                    @unlink($f);
                }
            }
            @rmdir($this->tempCacheDir);
        }
        parent::tearDown();
    }

    public function testFileCacheDoesNotInstantiateArbitraryObjectsOnDeserialization(): void
    {
        $cache = new Cache($this->tempCacheDir);
        $key = 'canary_obj_test';

        $rawSerialized = serialize([
            'value' => new VulnerableCanaryClass(),
            'expires_at' => 0,
        ]);

        $filePath = $this->tempCacheDir . '/' . md5($key) . '.cache';
        file_put_contents($filePath, $rawSerialized);

        $retrieved = $cache->get($key);

        $this->assertInstanceOf(\__PHP_Incomplete_Class::class, $retrieved);
        $this->assertNotInstanceOf(VulnerableCanaryClass::class, $retrieved);
    }

    public function testRedisSerializerDoesNotInstantiateArbitraryObjects(): void
    {
        $serializer = new RedisSerializer();
        $raw = serialize(new VulnerableCanaryClass());

        $unserialized = $serializer->unserialize($raw);

        $this->assertInstanceOf(\__PHP_Incomplete_Class::class, $unserialized);
        $this->assertNotInstanceOf(VulnerableCanaryClass::class, $unserialized);
    }
}
