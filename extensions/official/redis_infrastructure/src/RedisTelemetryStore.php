<?php

declare(strict_types=1);

namespace Manux\Extension\RedisInfrastructure;

use App\Monitoring\Telemetry\InMemoryTelemetryStore;
use App\Monitoring\Telemetry\TelemetryStoreInterface;
use Throwable;

final class RedisTelemetryStore implements TelemetryStoreInterface
{
    private mixed $redis;
    private InMemoryTelemetryStore $fallback;
    private string $prefix;

    public function __construct(mixed $redis = null, string $prefix = 'metrics:')
    {
        $this->redis = $redis;
        $this->prefix = $prefix;
        $this->fallback = new InMemoryTelemetryStore();
    }

    public function getRedis(): mixed
    {
        return $this->redis;
    }

    public function increment(string $metric, int $amount = 1, array $labels = []): void
    {
        $key = $this->formatMetricKey($metric, $labels);
        $this->fallback->increment($metric, $amount, $labels);

        if ($this->redis === null) {
            return;
        }

        try {
            if (method_exists($this->redis, 'hIncrBy')) {
                $this->redis->hIncrBy($this->prefix . 'counters', $key, $amount);
            } elseif (method_exists($this->redis, 'incrBy')) {
                $this->redis->incrBy($this->prefix . 'counter:' . $key, $amount);
            }
        } catch (Throwable $e) {
            error_log($e->getMessage());
        }
    }

    public function gauge(string $metric, float|int $value, array $labels = []): void
    {
        $key = $this->formatMetricKey($metric, $labels);
        $this->fallback->gauge($metric, $value, $labels);

        if ($this->redis === null) {
            return;
        }

        try {
            if (method_exists($this->redis, 'hSet')) {
                $this->redis->hSet($this->prefix . 'gauges', $key, (string)$value);
            } elseif (method_exists($this->redis, 'set')) {
                $this->redis->set($this->prefix . 'gauge:' . $key, (string)$value);
            }
        } catch (Throwable $e) {
            error_log($e->getMessage());
        }
    }

    public function observe(string $metric, float $value, array $labels = []): void
    {
        $key = $this->formatMetricKey($metric, $labels);
        $this->fallback->observe($metric, $value, $labels);

        if ($this->redis === null) {
            return;
        }

        try {
            if (method_exists($this->redis, 'rPush')) {
                $listKey = $this->prefix . 'histograms:' . $key;
                $this->redis->rPush($listKey, (string)$value);
                if (method_exists($this->redis, 'lTrim')) {
                    $this->redis->lTrim($listKey, -10000, -1);
                }
            }
        } catch (Throwable $e) {
            error_log($e->getMessage());
        }
    }

    public function getCounters(): array
    {
        if ($this->redis !== null) {
            try {
                if (method_exists($this->redis, 'hGetAll')) {
                    $redisCounters = $this->redis->hGetAll($this->prefix . 'counters');
                    if (is_array($redisCounters) && !empty($redisCounters)) {
                        $parsed = [];
                        foreach ($redisCounters as $k => $v) {
                            $parsed[(string)$k] = (int)$v;
                        }
                        return $parsed;
                    }
                }
            } catch (Throwable $e) {
                error_log($e->getMessage());
            }
        }

        return $this->fallback->getCounters();
    }

    public function getGauges(): array
    {
        if ($this->redis !== null) {
            try {
                if (method_exists($this->redis, 'hGetAll')) {
                    $redisGauges = $this->redis->hGetAll($this->prefix . 'gauges');
                    if (is_array($redisGauges) && !empty($redisGauges)) {
                        $parsed = [];
                        foreach ($redisGauges as $k => $v) {
                            $parsed[(string)$k] = is_numeric($v) ? (float)$v : $v;
                        }
                        return $parsed;
                    }
                }
            } catch (Throwable $e) {
                error_log($e->getMessage());
            }
        }

        return $this->fallback->getGauges();
    }

    public function getHistograms(): array
    {
        return $this->fallback->getHistograms();
    }

    public function reset(): void
    {
        $this->fallback->reset();

        if ($this->redis !== null) {
            try {
                if (method_exists($this->redis, 'del')) {
                    $this->redis->del($this->prefix . 'counters', $this->prefix . 'gauges');
                }
            } catch (Throwable $e) {
                error_log($e->getMessage());
            }
        }
    }

    private function formatMetricKey(string $name, array $labels = []): string
    {
        if (empty($labels)) {
            return $name;
        }

        $formatted = [];
        foreach ($labels as $k => $v) {
            $safeVal = str_replace(['\\', '"'], ['\\\\', '\"'], (string)$v);
            $formatted[] = "{$k}=\"{$safeVal}\"";
        }

        return $name . '{' . implode(',', $formatted) . '}';
    }
}
