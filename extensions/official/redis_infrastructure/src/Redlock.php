<?php

declare(strict_types=1);

namespace Manux\Extension\RedisInfrastructure;

use App\Logging\Logger;
use Exception;
use Redis;

final class Redlock
{
    private static array $memoryLocks = [];
    private ?Redis $redis = null;
    private Logger $logger;
    private bool $allowMemoryFallback;

    public function __construct(?Redis $redis = null, ?Logger $logger = null, bool $allowMemoryFallback = false)
    {
        $this->redis = $redis;
        $this->logger = $logger ?? new Logger();
        $this->allowMemoryFallback = $allowMemoryFallback || (defined('PHPUNIT_RUNNING') && PHPUNIT_RUNNING && $redis === null);
    }

    public function lock(string $resource, int $ttlMs = 10000): ?string
    {
        $token = bin2hex(random_bytes(16));
        $key = "lock:" . $resource;

        if ($this->redis !== null && method_exists($this->redis, 'isConnected') && $this->redis->isConnected()) {
            try {
                $acquired = $this->redis->set($key, $token, ['NX', 'PX' => $ttlMs]);
                if ($acquired) {
                    return $token;
                }
                return null;
            } catch (Exception $e) {
                $this->logger->warning($e->getMessage(), ['resource' => $resource]);
            }
        }

        if (!$this->allowMemoryFallback) {
            return null;
        }

        if (isset(self::$memoryLocks[$key]) && self::$memoryLocks[$key]['expires_at'] > microtime(true)) {
            return null;
        }

        self::$memoryLocks[$key] = [
            'token' => $token,
            'expires_at' => microtime(true) + ($ttlMs / 1000),
        ];

        return $token;
    }

    public function unlock(string $resource, string $token): bool
    {
        $key = "lock:" . $resource;

        if ($this->redis !== null && method_exists($this->redis, 'isConnected') && $this->redis->isConnected()) {
            try {
                $script = '
                    if redis.call("get", KEYS[1]) == ARGV[1] then
                        return redis.call("del", KEYS[1])
                    else
                        return 0
                    end
                ';
                return (bool) $this->redis->eval($script, [$key, $token], 1);
            } catch (Exception $e) {
                $this->logger->warning($e->getMessage(), ['resource' => $resource]);
            }
        }

        if (!$this->allowMemoryFallback) {
            return false;
        }

        if (isset(self::$memoryLocks[$key]) && self::$memoryLocks[$key]['token'] === $token) {
            unset(self::$memoryLocks[$key]);
            return true;
        }

        return false;
    }

    public static function clearMemoryLocks(): void
    {
        self::$memoryLocks = [];
    }
}
