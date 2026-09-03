<?php

declare(strict_types=1);

namespace App\Cache;

use Psr\SimpleCache\CacheInterface;
use Redis;

class RedisCacheDriver implements CacheInterface
{
    private mixed $redis;
    private array $activeTags = [];

    public function __construct(array $config = [])
    {
        $host = $config['host'] ?? '127.0.0.1';
        $port = (int)($config['port'] ?? 6379);

        if (class_exists(\Redis::class)) {
            try {
                $this->redis = new Redis();
                @$this->redis->connect($host, $port, 1.5);
            } catch (\Throwable $e) {
                $this->redis = null;
            }
        } else {
            $this->redis = null;
        }
    }

    public function tags(array $tags): self
    {
        $clone = clone $this;
        $clone->activeTags = $tags;
        return $clone;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        if (!$this->redis || !$this->redis->isConnected()) {
            return $default;
        }

        $val = $this->redis->get("cache:{$key}");
        if ($val === false || $val === null) {
            return $default;
        }

        $data = @unserialize($val, ['allowed_classes' => false]);
        return $data !== false ? $data : $default;
    }

    public function set(string $key, mixed $value, \DateInterval|int|null $ttl = null): bool
    {
        if (!$this->redis || !$this->redis->isConnected()) {
            return false;
        }

        $seconds = 0;
        if ($ttl instanceof \DateInterval) {
            $now = new \DateTimeImmutable();
            $seconds = $now->add($ttl)->getTimestamp() - time();
        } elseif (is_int($ttl)) {
            $seconds = $ttl;
        }

        $serialized = serialize($value);
        if ($seconds > 0) {
            $res = $this->redis->setEx("cache:{$key}", $seconds, $serialized);
        } else {
            $res = $this->redis->set("cache:{$key}", $serialized);
        }

        if ($res && !empty($this->activeTags)) {
            foreach ($this->activeTags as $tag) {
                $this->redis->sAdd("tag:{$tag}", "cache:{$key}");
            }
        }

        return (bool)$res;
    }

    public function delete(string $key): bool
    {
        if (!$this->redis || !$this->redis->isConnected()) {
            return false;
        }
        return (bool)$this->redis->del("cache:{$key}");
    }

    public function clear(): bool
    {
        if (!$this->redis || !$this->redis->isConnected()) {
            return false;
        }
        return (bool)$this->redis->flushDB();
    }

    public function flushTags(array $tags): bool
    {
        if (!$this->redis || !$this->redis->isConnected()) {
            return false;
        }

        foreach ($tags as $tag) {
            $keys = $this->redis->sMembers("tag:{$tag}");
            if (is_array($keys) && !empty($keys)) {
                $this->redis->del(...$keys);
            }
            $this->redis->del("tag:{$tag}");
        }

        return true;
    }

    public function remember(string $key, int $ttl, callable $callback): mixed
    {
        $cached = $this->get($key);
        if ($cached !== null) {
            return $cached;
        }

        if ($this->redis && $this->redis->isConnected()) {
            $lockKey = "lock:{$key}";
            $acquired = $this->redis->set($lockKey, '1', ['nx', 'ex' => 5]);
            if ($acquired) {
                try {
                    $fresh = $callback();
                    $this->set($key, $fresh, $ttl);
                    return $fresh;
                } finally {
                    $this->redis->del($lockKey);
                }
            }
        }

        $fresh = $callback();
        $this->set($key, $fresh, $ttl);
        return $fresh;
    }

    public function getMultiple(iterable $keys, mixed $default = null): iterable
    {
        $res = [];
        foreach ($keys as $k) {
            $res[$k] = $this->get((string)$k, $default);
        }
        return $res;
    }

    public function setMultiple(iterable $values, \DateInterval|int|null $ttl = null): bool
    {
        foreach ($values as $k => $v) {
            $this->set((string)$k, $v, $ttl);
        }
        return true;
    }

    public function deleteMultiple(iterable $keys): bool
    {
        foreach ($keys as $k) {
            $this->delete((string)$k);
        }
        return true;
    }

    public function has(string $key): bool
    {
        if (!$this->redis || !$this->redis->isConnected()) {
            return false;
        }
        return (bool)$this->redis->exists("cache:{$key}");
    }
}
