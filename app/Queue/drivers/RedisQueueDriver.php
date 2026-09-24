<?php

declare(strict_types=1);

namespace App\Queue\drivers;

use App\Queue\AckableQueueInterface;
use App\Queue\Job;
use App\Queue\JobSerializerInterface;
use App\Queue\QueueInterface;
use Redis;

class RedisQueueDriver implements QueueInterface, AckableQueueInterface
{
    private mixed $redis;
    private array $config;
    private JobSerializerInterface $serializer;

    public function __construct(array $config = [], ?JobSerializerInterface $serializer = null)
    {
        $this->config = $config;
        $this->serializer = $serializer ?? app(JobSerializerInterface::class);
        $host = $config['host'] ?? '127.0.0.1';
        $port = (int)($config['port'] ?? 6379);

        if (class_exists(\Redis::class)) {
            try {
                $this->redis = new Redis();
                $this->redis->connect($host, $port, 1.5);
            } catch (\Throwable) {
                $this->redis = null;
            }
        } else {
            $this->redis = null;
        }
    }

    public function isHealthy(): bool
    {
        return $this->redis instanceof Redis && $this->redis->isConnected();
    }

    public function push(Job $job, string $queue = 'default'): bool
    {
        $serialized = $this->serializer->encode($job);
        $payload = json_encode([
            'job' => $serialized,
            'pushed_at' => time(),
        ]);

        if (!$this->isHealthy()) {
            return false;
        }
        if ($job->availableAt > time()) {
            return (bool)$this->redis->zAdd("queues:{$queue}:delayed", $job->availableAt, (string)$payload);
        }
        return (bool)$this->redis->rPush("queues:{$queue}", $payload);
    }

    public function pop(string $queue = 'default', int $leaseSeconds = 60): ?Job
    {
        if (!$this->isHealthy()) {
            return null;
        }
        $this->promoteDelayed($queue);
        $this->reclaimExpired($queue, $leaseSeconds);

        $payloadStr = $this->redis->lPop("queues:{$queue}");
        if (!is_string($payloadStr) || $payloadStr === '') {
            return null;
        }

        $expiry = time() + max(10, $leaseSeconds);
        $this->redis->zAdd("queues:{$queue}:reserved", $expiry, $payloadStr);

        $payload = json_decode($payloadStr, true);
        if (is_array($payload) && isset($payload['job'])) {
            $job = $this->serializer->decode((string)$payload['job']);
            if ($job instanceof Job) {
                $job->reservationPayload = $payloadStr;
                return $job;
            }
        }
        return null;
    }

    public function ack(Job $job, string $queue = 'default'): bool
    {
        if (!$this->isHealthy() || $job->reservationPayload === null) {
            return false;
        }
        $this->redis->zRem("queues:{$queue}:reserved", $job->reservationPayload);
        $job->reservationPayload = null;
        return true;
    }

    public function nack(Job $job, string $queue = 'default', int $delaySeconds = 0): bool
    {
        if (!$this->isHealthy()) {
            return false;
        }
        if ($job->reservationPayload !== null) {
            $this->redis->zRem("queues:{$queue}:reserved", $job->reservationPayload);
            $job->reservationPayload = null;
        }

        if ($delaySeconds > 0) {
            $job->releaseAfter($delaySeconds);
        }

        return $this->push($job, $queue);
    }

    public function reclaimExpired(string $queue = 'default', int $leaseSeconds = 60): int
    {
        if (!$this->isHealthy()) {
            return 0;
        }
        $key = "queues:{$queue}:reserved";
        $expiredPayloads = $this->redis->zRangeByScore($key, '-inf', (string)time());
        if (!is_array($expiredPayloads) || empty($expiredPayloads)) {
            return 0;
        }

        $reclaimed = 0;
        foreach ($expiredPayloads as $payload) {
            if (!is_string($payload) || $this->redis->zRem($key, $payload) < 1) {
                continue;
            }
            $this->redis->rPush("queues:{$queue}", $payload);
            $reclaimed++;
        }

        return $reclaimed;
    }

    public function size(string $queue = 'default'): int
    {
        if (!$this->isHealthy()) {
            return 0;
        }
        return (int)$this->redis->lLen("queues:{$queue}") + (int)$this->redis->zCard("queues:{$queue}:delayed") + (int)$this->redis->zCard("queues:{$queue}:reserved");
    }

    public function clear(string $queue = 'default'): bool
    {
        if (!$this->isHealthy()) {
            return false;
        }
        $this->redis->del("queues:{$queue}", "queues:{$queue}:delayed", "queues:{$queue}:reserved");
        return true;
    }

    public function getConfig(): array
    {
        return $this->config;
    }

    private function promoteDelayed(string $queue): void
    {
        $key = "queues:{$queue}:delayed";
        $payloads = $this->redis->zRangeByScore($key, '-inf', (string)time());
        if (!is_array($payloads)) {
            return;
        }
        foreach ($payloads as $payload) {
            if (!is_string($payload) || $this->redis->zRem($key, $payload) < 1) {
                continue;
            }
            $this->redis->rPush("queues:{$queue}", $payload);
        }
    }
}
