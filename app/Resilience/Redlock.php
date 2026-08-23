<?php

declare(strict_types=1);

namespace App\Resilience;

use Redis;
use Exception;

final class Redlock
{
    private ?Redis $redis = null;

    public function __construct(?Redis $redis = null)
    {
        $this->redis = $redis;
    }

    public function lock(string $resource, int $ttlMs = 10000): ?string
    {
        $token = bin2hex(random_bytes(16));
        $key = "lock:" . $resource;

        if ($this->redis !== null) {
            try {
                $acquired = $this->redis->set($key, $token, ['NX', 'PX' => $ttlMs]);
                if ($acquired) {
                    return $token;
                }
                return null;
            } catch (Exception) {
                // Fallback to local memory lock simulation when Redis is offline
            }
        }

        // Local in-memory fallback for test/single-instance mode
        static $memoryLocks = [];
        if (isset($memoryLocks[$key]) && $memoryLocks[$key]['expires_at'] > microtime(true)) {
            return null;
        }

        $memoryLocks[$key] = [
            'token' => $token,
            'expires_at' => microtime(true) + ($ttlMs / 1000),
        ];

        return $token;
    }

    public function unlock(string $resource, string $token): bool
    {
        $key = "lock:" . $resource;

        if ($this->redis !== null) {
            try {
                $script = '
                    if redis.call("get", KEYS[1]) == ARGV[1] then
                        return redis.call("del", KEYS[1])
                    else
                        return 0
                    end
                ';
                return (bool) $this->redis->eval($script, [$key, $token], 1);
            } catch (Exception) {
                // Fallback
            }
        }

        // Memory fallback
        static $memoryLocks = [];
        if (isset($memoryLocks[$key]) && memoryLocks[$key]['token'] === $token) {
            unset($memoryLocks[$key]);
            return true;
        }

        return false;
    }
}
