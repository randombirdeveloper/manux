<?php

declare(strict_types=1);

namespace Manux\Extension\RedisInfrastructure;

use App\Logging\Logger;
use Exception;
use Redis;

final class RedisLockProvider
{
    private ?Redis $redis = null;
    private Logger $logger;
    private string $keyPrefix;

    public function __construct(?Redis $redis = null, ?Logger $logger = null, string $keyPrefix = 'lock:')
    {
        $this->redis = $redis;
        $this->logger = $logger ?? new Logger();
        $this->keyPrefix = $keyPrefix;
    }

    public function lock(string $resource, int $ttlMs = 10000): ?string
    {
        if ($this->redis === null || !method_exists($this->redis, 'isConnected') || !$this->redis->isConnected()) {
            return null;
        }

        $token = bin2hex(random_bytes(16));
        $key = $this->keyPrefix . $resource;

        try {
            $acquired = $this->redis->set($key, $token, ['NX', 'PX' => $ttlMs]);
            if ($acquired) {
                return $token;
            }
            return null;
        } catch (Exception $e) {
            $this->logger->warning($e->getMessage(), ['resource' => $resource]);
            return null;
        }
    }

    public function unlock(string $resource, string $token): bool
    {
        if ($this->redis === null || !method_exists($this->redis, 'isConnected') || !$this->redis->isConnected()) {
            return false;
        }

        $key = $this->keyPrefix . $resource;

        try {
            $script = 'if redis.call("get", KEYS[1]) == ARGV[1] then return redis.call("del", KEYS[1]) else return 0 end';
            return (bool)$this->redis->eval($script, [$key, $token], 1);
        } catch (Exception $e) {
            $this->logger->warning($e->getMessage(), ['resource' => $resource]);
            return false;
        }
    }

    public function isHealthy(): bool
    {
        return $this->redis !== null && method_exists($this->redis, 'isConnected') && $this->redis->isConnected();
    }
}
