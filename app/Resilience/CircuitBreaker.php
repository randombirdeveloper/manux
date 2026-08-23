<?php

declare(strict_types=1);

namespace App\Resilience;

class CircuitBreaker
{
    private string $serviceName;
    private int $failureThreshold;
    private int $cooldownSeconds;
    private static array $stateStore = [];

    public function __construct(string $serviceName, int $failureThreshold = 3, int $cooldownSeconds = 30)
    {
        $this->serviceName = $serviceName;
        $this->failureThreshold = $failureThreshold;
        $this->cooldownSeconds = $cooldownSeconds;
    }

    public function call(callable $action, ?callable $fallback = null): mixed
    {
        $state = $this->getState();
        if ($state['status'] === 'OPEN') {
            if (time() - $state['last_failure'] > $this->cooldownSeconds) {
                // Transition to HALF_OPEN
                $this->setState('HALF_OPEN', $state['failures'], $state['last_failure']);
            } else {
                if ($fallback) {
                    return $fallback();
                }
                throw new \RuntimeException("Circuit breaker for service '{$this->serviceName}' is OPEN");
            }
        }

        try {
            $result = $action();
            if ($state['status'] !== 'CLOSED') {
                $this->setState('CLOSED', 0, 0);
            }
            return $result;
        } catch (\Throwable $e) {
            $failures = $state['failures'] + 1;
            $newStatus = $failures >= $this->failureThreshold ? 'OPEN' : 'CLOSED';
            $this->setState($newStatus, $failures, time());

            if ($fallback) {
                return $fallback();
            }

            throw $e;
        }
    }

    public function getState(): array
    {
        return self::$stateStore[$this->serviceName] ?? [
            'status' => 'CLOSED',
            'failures' => 0,
            'last_failure' => 0,
        ];
    }

    private function setState(string $status, int $failures, int $lastFailure): void
    {
        self::$stateStore[$this->serviceName] = [
            'status' => $status,
            'failures' => $failures,
            'last_failure' => $lastFailure,
        ];
    }
}
