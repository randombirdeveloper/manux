<?php

declare(strict_types=1);

namespace Tests\Integration;

use App\Cache\Cache;
use App\Security\SlidingWindowRateLimiter;
use PHPUnit\Framework\TestCase;

class AdvancedRateLimiterTest extends TestCase
{
    private string $storageDir;
    private Cache $cache;
    private SlidingWindowRateLimiter $limiter;

    protected function setUp(): void
    {
        parent::setUp();
        $this->storageDir = sys_get_temp_dir() . '/test_rl_' . uniqid();
        $this->cache = new Cache($this->storageDir);
        $this->limiter = new SlidingWindowRateLimiter($this->cache);
    }

    protected function tearDown(): void
    {
        $this->cache->clear();
        if (is_dir($this->storageDir)) {
            @rmdir($this->storageDir);
        }
        parent::tearDown();
    }

    public function testHitAndAttempts(): void
    {
        $this->assertEquals(0, $this->limiter->attempts('user_1'));
        $this->assertEquals(1, $this->limiter->hit('user_1', 60));
        $this->assertEquals(2, $this->limiter->hit('user_1', 60));
        $this->assertEquals(2, $this->limiter->attempts('user_1'));
    }

    public function testTooManyAttempts(): void
    {
        $this->assertFalse($this->limiter->tooManyAttempts('api_client', 2));
        $this->limiter->hit('api_client', 60);
        $this->limiter->hit('api_client', 60);
        $this->assertTrue($this->limiter->tooManyAttempts('api_client', 2));
    }

    public function testResetAttempts(): void
    {
        $this->limiter->hit('reset_client', 60);
        $this->assertEquals(1, $this->limiter->attempts('reset_client'));
        $this->limiter->resetAttempts('reset_client');
        $this->assertEquals(0, $this->limiter->attempts('reset_client'));
    }
}
