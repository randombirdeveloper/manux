<?php

declare(strict_types=1);

namespace App\Resilience;

use App\Core\Container;
use App\Metrics\MetricsCollector;
use Psr\SimpleCache\CacheInterface;

class CircuitBreaker
{
    private string $serviceName;
    private int $failureThreshold;
    private int $cooldownSeconds;
    private int $halfOpenAttempts;
    private ?CacheInterface $cache;
    private static array $stateStore = [];

    public function __construct(
        string $serviceName,
        int $failureThreshold = 3,
        int $cooldownSeconds = 30,
        ?CacheInterface $cache = null,
        int $halfOpenAttempts = 3
    ) {
        $this->serviceName = $serviceName;
        $this->failureThreshold = $failureThreshold;
        $this->cooldownSeconds = $cooldownSeconds;
        $this->halfOpenAttempts = max(1, $halfOpenAttempts);
        $this->cache = $cache ?? (Container::getInstance()->has(CacheInterface::class)
            ? Container::getInstance()->get(CacheInterface::class)
            : null);
    }

    public function call(callable $action, mixed $fallback = null): mixed
    {
        $state = $this->getState();
        if ($state['status'] === 'OPEN') {
            if (time() - $state['last_failure'] > $this->cooldownSeconds) {
                $this->setState('HALF_OPEN', $state['failures'], $state['last_failure'], 0);
                $state = $this->getState();
            } else {
                if ($fallback !== null) {
                    return $this->executeFallback($fallback);
                }
                throw new \RuntimeException("Circuit breaker for service '{$this->serviceName}' is OPEN");
            }
        }

        MetricsCollector::incrementCounter('circuit_breaker_calls_total', 1, [
            'service' => $this->serviceName,
            'status' => (string)$state['status'],
        ]);

        try {
            $result = $action();

            if ($state['status'] === 'HALF_OPEN') {
                $successes = ($state['half_open_successes'] ?? 0) + 1;
                if ($successes >= $this->halfOpenAttempts) {
                    $this->setState('CLOSED', 0, 0, 0);
                } else {
                    $this->setState('HALF_OPEN', $state['failures'], $state['last_failure'], $successes);
                }
            } else {
                $this->setState('CLOSED', 0, 0, 0);
            }

            MetricsCollector::incrementCounter('circuit_breaker_success_total', 1, [
                'service' => $this->serviceName,
            ]);

            return $result;
        } catch (\Throwable $e) {
            MetricsCollector::incrementCounter('circuit_breaker_failure_total', 1, [
                'service' => $this->serviceName,
            ]);

            if ($state['status'] === 'HALF_OPEN') {
                $this->setState('OPEN', $this->failureThreshold, time(), 0);
                MetricsCollector::incrementCounter('circuit_breaker_opened_total');
            } else {
                $failures = $state['failures'] + 1;
                $newStatus = $failures >= $this->failureThreshold ? 'OPEN' : 'CLOSED';
                $this->setState($newStatus, $failures, time(), 0);

                if ($newStatus === 'OPEN') {
                    MetricsCollector::incrementCounter('circuit_breaker_opened_total');
                }
            }

            if ($fallback !== null) {
                return $this->executeFallback($fallback);
            }

            throw $e;
        }
    }

    private function executeFallback(mixed $fallback): mixed
    {
        if (is_callable($fallback)) {
            return $fallback();
        }

        if (is_array($fallback)) {
            $lastException = null;
            foreach ($fallback as $candidate) {
                if (is_callable($candidate)) {
                    try {
                        return $candidate();
                    } catch (\Throwable $e) {
                        $lastException = $e;
                    }
                }
            }
            if ($lastException !== null) {
                throw $lastException;
            }
        }

        throw new \RuntimeException("Circuit breaker for service '{$this->serviceName}' is OPEN");
    }

    public function getState(): array
    {
        $cacheKey = 'circuit_breaker:' . $this->serviceName;
        if ($this->cache !== null) {
            try {
                $cached = $this->cache->get($cacheKey);
                if (is_array($cached) && isset($cached['status'], $cached['failures'], $cached['last_failure'])) {
                    return $cached;
                }
            } catch (\Throwable $e) {
                self::$stateStore[$this->serviceName] = self::$stateStore[$this->serviceName] ?? [
                    'status' => 'CLOSED',
                    'failures' => 0,
                    'last_failure' => 0,
                    'half_open_successes' => 0,
                ];
            }
        }

        return self::$stateStore[$this->serviceName] ?? [
            'status' => 'CLOSED',
            'failures' => 0,
            'last_failure' => 0,
            'half_open_successes' => 0,
        ];
    }

    private function setState(string $status, int $failures, int $lastFailure, int $halfOpenSuccesses = 0): void
    {
        $payload = [
            'status' => $status,
            'failures' => $failures,
            'last_failure' => $lastFailure,
            'half_open_successes' => $halfOpenSuccesses,
        ];

        self::$stateStore[$this->serviceName] = $payload;

        if ($this->cache !== null) {
            try {
                $cacheKey = 'circuit_breaker:' . $this->serviceName;
                $this->cache->set($cacheKey, $payload, max(60, $this->cooldownSeconds * 3));
            } catch (\Throwable $e) {
                self::$stateStore[$this->serviceName] = $payload;
            }
        }
    }
}
