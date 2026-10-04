<?php

declare(strict_types=1);

namespace Tests\Unit\Cache;

use App\Cache\CacheKeyRegistry;
use PHPUnit\Framework\TestCase;

final class TenantCacheIsolationTest extends TestCase
{
    public function testDifferentTenantsProduceDistinctKeys(): void
    {
        $keyA = CacheKeyRegistry::thread('tenant_a', 100);
        $keyB = CacheKeyRegistry::thread('tenant_b', 100);

        self::assertNotSame($keyA, $keyB);
        self::assertSame('forum.forum.thread.tenant_a.100', $keyA);
        self::assertSame('forum.forum.thread.tenant_b.100', $keyB);
    }

    public function testCategoryTreeKeysIncludeTenantScope(): void
    {
        $key1 = CacheKeyRegistry::categoryTree('tenant_one');
        $key2 = CacheKeyRegistry::categoryTree('tenant_two');

        self::assertNotSame($key1, $key2);
        self::assertStringContainsString('tenant_one', $key1);
        self::assertStringContainsString('tenant_two', $key2);
    }

    public function testSanitizationHandlesSpecialCharacters(): void
    {
        $key = CacheKeyRegistry::build('auth/user', 'session:key', 'tenant@test#1', 'id 42');

        self::assertSame('forum.auth_user.session_key.tenant_test_1.id_42', $key);
    }

    public function testTagsIncludeTenantAndDomainScopes(): void
    {
        $tags = CacheKeyRegistry::tags('forum', 'tenant_xyz');

        self::assertContains('domain:forum', $tags);
        self::assertContains('tenant:tenant_xyz', $tags);
        self::assertContains('domain_tenant:forum:tenant_xyz', $tags);
    }
}
