<?php

declare(strict_types=1);

namespace Tests\Unit\Queue;

use Manux\Extension\RedisInfrastructure\RedisQueueDriver;
use App\Queue\Job;
use App\Queue\PhpJobSerializer;
use PHPUnit\Framework\TestCase;

class DummyLuaTestJob extends Job
{
    public function handle(): void
    {
    }
}

class RedisLuaScriptsTest extends TestCase
{
    private RedisQueueDriver $driver;

    protected function setUp(): void
    {
        $this->driver = new RedisQueueDriver(['host' => '127.0.0.1', 'port' => 6379], new PhpJobSerializer([DummyLuaTestJob::class]));
    }

    public function testPopLuaScriptStructure(): void
    {
        $script = $this->driver->getPopLuaScript();
        $this->assertNotEmpty($script);
        $this->assertStringContainsString('KEYS[1]', $script);
        $this->assertStringContainsString('KEYS[2]', $script);
        $this->assertStringContainsString('KEYS[3]', $script);
        $this->assertStringContainsString('zrangebyscore', $script);
        $this->assertStringContainsString('zrem', $script);
        $this->assertStringContainsString('rpush', $script);
        $this->assertStringContainsString('lpop', $script);
        $this->assertStringContainsString('zadd', $script);
    }

    public function testAckLuaScriptStructure(): void
    {
        $script = $this->driver->getAckLuaScript();
        $this->assertNotEmpty($script);
        $this->assertStringContainsString('KEYS[1]', $script);
        $this->assertStringContainsString('ARGV[1]', $script);
        $this->assertStringContainsString('zrem', $script);
    }

    public function testNackLuaScriptStructure(): void
    {
        $script = $this->driver->getNackLuaScript();
        $this->assertNotEmpty($script);
        $this->assertStringContainsString('KEYS[1]', $script);
        $this->assertStringContainsString('KEYS[2]', $script);
        $this->assertStringContainsString('KEYS[3]', $script);
        $this->assertStringContainsString('delaySeconds', $script);
        $this->assertStringContainsString('zrem', $script);
        $this->assertStringContainsString('zadd', $script);
        $this->assertStringContainsString('rpush', $script);
    }

    public function testPushJobPayloadFormatWithoutConnection(): void
    {
        $job = new DummyLuaTestJob();
        $res = $this->driver->push($job, 'test_queue');
        $this->assertFalse($res);
    }
}
