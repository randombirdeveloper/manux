<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Resilience\CircuitBreaker;
use PHPUnit\Framework\TestCase;
use Psr\SimpleCache\CacheInterface;

final class PersistentCircuitBreakerTest extends TestCase
{
    public function testCircuitBreakerPersistsStateInCache(): void
    {
        $storage = new \ArrayObject();
        $mockCache = $this->createMock(CacheInterface::class);
        $mockCache->method('get')->willReturnCallback(function (string $key) use ($storage) {
            return $storage->offsetExists($key) ? $storage->offsetGet($key) : null;
        });
        $mockCache->method('set')->willReturnCallback(function (string $key, $value) use ($storage) {
            $storage->offsetSet($key, $value);
            return true;
        });

        $breaker = new CircuitBreaker('billing_api', 2, 60, $mockCache);

        $res = $breaker->call(fn () => 'payment_ok');
        self::assertSame('payment_ok', $res);

        try {
            $breaker->call(function () {
                throw new \RuntimeException('Gateway timeout 1');
            });
        } catch (\Throwable) {
        }

        try {
            $breaker->call(function () {
                throw new \RuntimeException('Gateway timeout 2');
            });
        } catch (\Throwable) {
        }

        self::assertTrue($storage->offsetExists('circuit_breaker:billing_api'));
        $cachedState = $storage['circuit_breaker:billing_api'];
        self::assertIsArray($cachedState);
        self::assertSame('OPEN', $cachedState['status']);
        self::assertSame(2, $cachedState['failures']);

        $fallbackResult = $breaker->call(fn () => 'live_call', fn () => 'fallback_executed');
        self::assertSame('fallback_executed', $fallbackResult);
    }

    public function testHalfOpenRequiresConfiguredSuccessfulAttemptsBeforeClosing(): void
    {
        $storage = [
            'circuit_breaker:payment_gateway' => [
                'status' => 'OPEN',
                'failures' => 3,
                'last_failure' => time() - 100,
                'half_open_successes' => 0,
            ],
        ];

        $mockCache = $this->createMock(CacheInterface::class);
        $mockCache->method('get')->willReturnCallback(function (string $key) use (&$storage) {
            return $storage[$key] ?? null;
        });
        $mockCache->method('set')->willReturnCallback(function (string $key, $value) use (&$storage) {
            $storage[$key] = $value;
            return true;
        });

        $breaker = new CircuitBreaker('payment_gateway', 3, 30, $mockCache, 2);

        $res1 = $breaker->call(fn () => 'attempt_1_ok');
        self::assertSame('attempt_1_ok', $res1);
        self::assertSame('HALF_OPEN', $storage['circuit_breaker:payment_gateway']['status']);
        self::assertSame(1, $storage['circuit_breaker:payment_gateway']['half_open_successes']);

        $res2 = $breaker->call(fn () => 'attempt_2_ok');
        self::assertSame('attempt_2_ok', $res2);
        self::assertSame('CLOSED', $storage['circuit_breaker:payment_gateway']['status']);
        self::assertSame(0, $storage['circuit_breaker:payment_gateway']['half_open_successes']);
    }

    public function testFallbackChainExecutesNextWhenFirstFails(): void
    {
        $breaker = new CircuitBreaker('fallback_chain_service', 1, 60, null);

        try {
            $breaker->call(function () {
                throw new \RuntimeException('Primary failed');
            });
        } catch (\Throwable) {
        }

        $fallbacks = [
            function () {
                throw new \RuntimeException('Secondary cache failed');
            },
            fn (): string => 'tertiary_stale_data',
        ];

        $result = $breaker->call(fn () => 'live', $fallbacks);
        self::assertSame('tertiary_stale_data', $result);
    }
}
