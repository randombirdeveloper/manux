<?php

declare(strict_types=1);

namespace Manux\Extension\RedisInfrastructure;

use App\Queue\AckableQueueInterface;
use App\Queue\Job;
use App\Queue\JobSerializerInterface;
use App\Queue\QueueInterface;
use Redis;
use Throwable;

final class RedisQueueDriver implements QueueInterface, AckableQueueInterface
{
    private mixed $redis;
    private array $config;
    private JobSerializerInterface $serializer;

    public function __construct(array $config = [], ?JobSerializerInterface $serializer = null)
    {
        $this->config = $config;
        $container = class_exists(\App\Core\Container::class) ? \App\Core\Container::getInstance() : null;
        $this->serializer = $serializer ?? ($container !== null && $container->has(JobSerializerInterface::class) ? $container->get(JobSerializerInterface::class) : new \App\Queue\PhpJobSerializer());
        $host = (string)($config['host'] ?? '127.0.0.1');
        $port = (int)($config['port'] ?? 6379);

        if (class_exists(Redis::class)) {
            try {
                $this->redis = new Redis();
                $timeout = (float)($config['timeout'] ?? 1.5);
                @$this->redis->connect($host, $port, $timeout);
                if (isset($config['password']) && is_string($config['password']) && $config['password'] !== '') {
                    @$this->redis->auth($config['password']);
                }
                if (isset($config['database']) && is_numeric($config['database'])) {
                    @$this->redis->select((int)$config['database']);
                }
            } catch (Throwable $e) {
                error_log($e->getMessage());
                $this->redis = null;
            }
        } else {
            $this->redis = null;
        }
    }

    public function isHealthy(): bool
    {
        return $this->redis instanceof Redis && method_exists($this->redis, 'isConnected') && $this->redis->isConnected();
    }

    public function push(Job $job, string $queue = 'default'): bool
    {
        $serialized = $this->serializer->encode($job);
        $jobId = bin2hex(random_bytes(16));
        $payload = (string)json_encode([
            'id' => $jobId,
            'job' => $serialized,
            'pushed_at' => time(),
            'attempts' => $job->attempts,
        ], JSON_UNESCAPED_UNICODE);

        if (!$this->isHealthy()) {
            return false;
        }

        if ($job->availableAt > time()) {
            return (bool)$this->redis->zAdd("queues:{$queue}:delayed", $job->availableAt, $payload);
        }

        return (bool)$this->redis->rPush("queues:{$queue}", $payload);
    }

    public function pop(string $queue = 'default', int $leaseSeconds = 60): ?Job
    {
        if (!$this->isHealthy()) {
            return null;
        }

        $now = time();
        $lease = max(10, $leaseSeconds);

        $keys = [
            "queues:{$queue}",
            "queues:{$queue}:delayed",
            "queues:{$queue}:reserved",
        ];

        $args = [
            (string)$now,
            (string)$lease,
        ];

        try {
            $payloadStr = $this->redis->eval(RedisQueueLuaScripts::POP, array_merge($keys, $args), 3);
        } catch (Throwable $e) {
            error_log($e->getMessage());
            $payloadStr = $this->fallbackPop($queue, $lease);
        }

        if (!is_string($payloadStr) || $payloadStr === '') {
            return null;
        }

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

        $keys = ["queues:{$queue}:reserved"];
        $args = [$job->reservationPayload];

        try {
            $res = (int)$this->redis->eval(RedisQueueLuaScripts::ACK, array_merge($keys, $args), 1);
            $job->reservationPayload = null;
            return $res > 0;
        } catch (Throwable $e) {
            error_log($e->getMessage());
            $this->redis->zRem("queues:{$queue}:reserved", $job->reservationPayload);
            $job->reservationPayload = null;
            return true;
        }
    }

    public function nack(Job $job, string $queue = 'default', int $delaySeconds = 0): bool
    {
        if (!$this->isHealthy()) {
            return false;
        }

        if ($job->reservationPayload === null) {
            return $this->push($job, $queue);
        }

        $keys = [
            "queues:{$queue}",
            "queues:{$queue}:delayed",
            "queues:{$queue}:reserved",
        ];

        $args = [
            $job->reservationPayload,
            (string)max(0, $delaySeconds),
            (string)time(),
        ];

        try {
            $this->redis->eval(RedisQueueLuaScripts::NACK, array_merge($keys, $args), 3);
            $job->reservationPayload = null;
            return true;
        } catch (Throwable $e) {
            error_log($e->getMessage());
            $this->redis->zRem("queues:{$queue}:reserved", $job->reservationPayload);
            $job->reservationPayload = null;
            if ($delaySeconds > 0) {
                $job->releaseAfter($delaySeconds);
            }
            return $this->push($job, $queue);
        }
    }

    public function deadLetter(Job $job, string $queue = 'default', string $deadLetterQueue = 'dead_letter'): bool
    {
        if (!$this->isHealthy() || $job->reservationPayload === null) {
            return false;
        }

        $keys = [
            "queues:{$queue}:reserved",
            "queues:{$deadLetterQueue}",
        ];

        $args = [$job->reservationPayload];

        try {
            $this->redis->eval(RedisQueueLuaScripts::DEAD_LETTER, array_merge($keys, $args), 2);
            $job->reservationPayload = null;
            return true;
        } catch (Throwable $e) {
            error_log($e->getMessage());
            $this->redis->zRem("queues:{$queue}:reserved", $job->reservationPayload);
            $this->redis->rPush("queues:{$deadLetterQueue}", $job->reservationPayload);
            $job->reservationPayload = null;
            return true;
        }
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

        return (int)$this->redis->lLen("queues:{$queue}")
            + (int)$this->redis->zCard("queues:{$queue}:delayed")
            + (int)$this->redis->zCard("queues:{$queue}:reserved");
    }

    public function clear(string $queue = 'default'): bool
    {
        if (!$this->isHealthy()) {
            return false;
        }

        $this->redis->del("queues:{$queue}", "queues:{$queue}:delayed", "queues:{$queue}:reserved");
        return true;
    }

    public function getPopLuaScript(): string
    {
        return RedisQueueLuaScripts::POP;
    }

    public function getAckLuaScript(): string
    {
        return RedisQueueLuaScripts::ACK;
    }

    public function getNackLuaScript(): string
    {
        return RedisQueueLuaScripts::NACK;
    }

    public function getDeadLetterLuaScript(): string
    {
        return RedisQueueLuaScripts::DEAD_LETTER;
    }

    private function fallbackPop(string $queue, int $leaseSeconds): ?string
    {
        $payloadStr = $this->redis->lPop("queues:{$queue}");
        if (!is_string($payloadStr) || $payloadStr === '') {
            return null;
        }

        $expiry = time() + max(10, $leaseSeconds);
        $this->redis->zAdd("queues:{$queue}:reserved", $expiry, $payloadStr);
        return $payloadStr;
    }
}
