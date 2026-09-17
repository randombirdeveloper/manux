<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Cache\Cache;
use App\Cache\HybridCacheManager;
use PHPUnit\Framework\TestCase;

final class HybridCacheTagVersioningTest extends TestCase
{
    public function testO1TagVersioningInvalidatesOnlyTargetedTag(): void
    {
        $cache = new HybridCacheManager(new Cache());
        $cache->tags(['posts'])->set('post_42', ['title' => 'Test Post'], 3600);
        $cache->tags(['users'])->set('user_1', ['name' => 'Alice'], 3600);
        $cache->set('system_settings', ['site_name' => 'Forum'], 3600);

        self::assertSame(['title' => 'Test Post'], $cache->get('post_42'));
        self::assertSame(['name' => 'Alice'], $cache->get('user_1'));
        self::assertSame(['site_name' => 'Forum'], $cache->get('system_settings'));

        $cache->flushTags(['posts']);

        self::assertNull($cache->get('post_42'));
        self::assertSame(['name' => 'Alice'], $cache->get('user_1'));
        self::assertSame(['site_name' => 'Forum'], $cache->get('system_settings'));
    }

    public function testMultiTenantTagIsolation(): void
    {
        $cache = new HybridCacheManager(new Cache());
        $cache->tags(['tenant:tenant_alpha', 'feed'])->set('feed_alpha', 'feed_data_alpha', 3600);
        $cache->tags(['tenant:tenant_beta', 'feed'])->set('feed_beta', 'feed_data_beta', 3600);

        self::assertSame('feed_data_alpha', $cache->get('feed_alpha'));
        self::assertSame('feed_data_beta', $cache->get('feed_beta'));

        $cache->flushTags(['tenant:tenant_alpha']);

        self::assertNull($cache->get('feed_alpha'));
        self::assertSame('feed_data_beta', $cache->get('feed_beta'));
    }

    public function testCompoundTagInvalidationOnAnyTagBump(): void
    {
        $cache = new HybridCacheManager(new Cache());
        $cache->tags(['topic:99', 'category:5'])->set('thread_summary', 'summary_data', 3600);

        self::assertSame('summary_data', $cache->get('thread_summary'));

        $cache->flushTags(['category:5']);

        self::assertNull($cache->get('thread_summary'));
    }
}
