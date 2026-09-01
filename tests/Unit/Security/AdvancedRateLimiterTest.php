<?php

declare(strict_types=1);

namespace Tests\Unit\Security;

use PHPUnit\Framework\TestCase;
use App\Security\SlidingWindowRateLimiter;
use App\Cache\Cache;

class AdvancedRateLimiterTest extends TestCase
{
    public function testSlidingWindowRateLimiting(): void
    {
        $cache = new Cache(sys_get_temp_dir() . '/rate_limit_test_' . uniqid());
        $limiter = new SlidingWindowRateLimiter($cache);

        $res1 = $limiter->attempt('user_123', 2, 60);
        $this->assertTrue($res1['allowed']);
        $this->assertEquals(1, $res1['remaining']);

        $res2 = $limiter->attempt('user_123', 2, 60);
        $this->assertTrue($res2['allowed']);
        $this->assertEquals(0, $res2['remaining']);

        $res3 = $limiter->attempt('user_123', 2, 60);
        $this->assertFalse($res3['allowed']);
        $this->assertEquals(0, $res3['remaining']);

        $cache->clear();
    }
}
