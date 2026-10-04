<?php

declare(strict_types=1);

namespace Manux\Extension\RedisInfrastructure;

use App\Cache\TtlAwareAdapterInterface;
use Psr\SimpleCache\CacheInterface;

final class RedisCacheDriver implements CacheInterface, TtlAwareAdapterInterface
{
    private mixed $redis = null;
    private array $activeTags = [];
    private array $config;
    private string $host;
    private int $port;
    private RedisConnector $connector;
    private RedisSerializer $serializer;
    private RedisTagManager $tagManager;

    public function __construct(array $config = [])
    {
        $this->config = $config;
        $this->host = (string)($config['host'] ?? '127.0.0.1');
        $this->port = (int)($config['port'] ?? 6379);
        $this->connector = new RedisConnector();
        $this->serializer = new RedisSerializer();
        $this->tagManager = new RedisTagManager();
        $this->connect();
    }

    public function ping(): bool
    {
        if ($this->connector->ping($this->redis)) {
            return true;
        }

        return $this->reconnect();
    }

    public function reconnect(): bool
    {
        return $this->connect();
    }

    private function connect(): bool
    {
        $this->redis = $this->connector->connect($this->config, $this->host, $this->port);
        return $this->redis !== null;
    }

    public function tags(array $tags): self
    {
        $clone = clone $this;
        $clone->activeTags = $tags;
        return $clone;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        if (!$this->redis || !method_exists($this->redis, 'isConnected') || !$this->redis->isConnected()) {
            return $default;
        }

        $val = $this->redis->get("cache:{$key}");
        if ($val === false || $val === null) {
            return $default;
        }

        $data = $this->serializer->unserialize((string)$val);
        return $data !== false ? $data : $default;
    }

    public function getRemainingTtl(string $key): ?int
    {
        if (!$this->redis || !method_exists($this->redis, 'isConnected') || !$this->redis->isConnected()) {
            return null;
        }

        try {
            $ttl = $this->redis->ttl("cache:{$key}");
            if ($ttl === -2) {
                return null;
            }
            if ($ttl === -1) {
                return 0;
            }
            return max(0, (int)$ttl);
        } catch (\Throwable) {
            return null;
        }
    }

    public function set(string $key, mixed $value, \DateInterval|int|null $ttl = null): bool
    {
        if (!$this->redis || !method_exists($this->redis, 'isConnected') || !$this->redis->isConnected()) {
            return false;
        }

        $seconds = $this->resolveTtlSeconds($ttl);
        if ($seconds < 0) {
            return $this->delete($key);
        }

        $serialized = $this->serializer->serialize($value);
        if ($seconds > 0) {
            $res = (bool)$this->redis->setEx("cache:{$key}", $seconds, $serialized);
        } else {
            $res = (bool)$this->redis->set("cache:{$key}", $serialized);
        }

        if ($res && !empty($this->activeTags)) {
            $this->tagManager->attachTags($this->redis, "cache:{$key}", $this->activeTags);
        }

        return $res;
    }

    public function delete(string $key): bool
    {
        if (!$this->redis || !method_exists($this->redis, 'isConnected') || !$this->redis->isConnected()) {
            return false;
        }
        return (bool)$this->redis->del("cache:{$key}");
    }

    public function clear(): bool
    {
        if (!$this->redis || !method_exists($this->redis, 'isConnected') || !$this->redis->isConnected()) {
            return false;
        }

        $iterator = null;
        while (true) {
            $keys = $this->redis->scan($iterator, 'cache:*', 100);
            if ($keys === false) {
                break;
            }
            if (!empty($keys)) {
                $this->redis->del(...$keys);
            }
            if ($iterator === 0 || $iterator === '0') {
                break;
            }
        }

        return true;
    }

    public function flushTags(array $tags): bool
    {
        return $this->tagManager->flushTags($this->redis, $tags);
    }

    public function remember(string $key, int $ttl, callable $callback): mixed
    {
        $cached = $this->get($key);
        if ($cached !== null) {
            return $cached;
        }

        if ($this->redis && method_exists($this->redis, 'isConnected') && $this->redis->isConnected()) {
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
        $keyList = [];
        foreach ($keys as $k) {
            $keyList[] = (string)$k;
        }

        if (empty($keyList)) {
            return [];
        }

        if (!$this->redis || !method_exists($this->redis, 'isConnected') || !$this->redis->isConnected()) {
            $fallback = [];
            foreach ($keyList as $k) {
                $fallback[$k] = $default;
            }
            return $fallback;
        }

        $prefixedKeys = array_map(static fn (string $k): string => "cache:{$k}", $keyList);
        $rawValues = $this->redis->mGet($prefixedKeys);

        $res = [];
        foreach ($keyList as $idx => $k) {
            $val = $rawValues[$idx] ?? false;
            if ($val === false) {
                $res[$k] = $default;
                continue;
            }
            $data = $this->serializer->unserialize((string)$val);
            $res[$k] = $data !== false ? $data : $default;
        }

        return $res;
    }

    public function setMultiple(iterable $values, \DateInterval|int|null $ttl = null): bool
    {
        if (!$this->redis || !method_exists($this->redis, 'isConnected') || !$this->redis->isConnected()) {
            return true;
        }

        $seconds = $this->resolveTtlSeconds($ttl);
        if ($seconds < 0) {
            return false;
        }

        if ($seconds > 0) {
            $pipeline = $this->redis->pipeline();
            foreach ($values as $k => $v) {
                $pipeline->setEx("cache:{$k}", $seconds, $this->serializer->serialize($v));
                if (!empty($this->activeTags)) {
                    $this->tagManager->attachTagsPipeline($pipeline, "cache:{$k}", $this->activeTags);
                }
            }
            $pipeline->{'exec'}();
            return true;
        }

        $msetData = [];
        foreach ($values as $k => $v) {
            $msetData["cache:{$k}"] = $this->serializer->serialize($v);
        }

        if (empty($msetData)) {
            return true;
        }

        $res = (bool)$this->redis->mSet($msetData);
        if ($res && !empty($this->activeTags)) {
            $pipeline = $this->redis->pipeline();
            foreach ($values as $k => $v) {
                $this->tagManager->attachTagsPipeline($pipeline, "cache:{$k}", $this->activeTags);
            }
            $pipeline->{'exec'}();
        }

        return $res;
    }

    public function deleteMultiple(iterable $keys): bool
    {
        $keyList = [];
        foreach ($keys as $k) {
            $keyList[] = "cache:{$k}";
        }

        if (empty($keyList)) {
            return true;
        }

        if (!$this->redis || !method_exists($this->redis, 'isConnected') || !$this->redis->isConnected()) {
            return true;
        }

        return (bool)$this->redis->del(...$keyList);
    }

    public function has(string $key): bool
    {
        if (!$this->redis || !method_exists($this->redis, 'isConnected') || !$this->redis->isConnected()) {
            return false;
        }
        return (bool)$this->redis->exists("cache:{$key}");
    }

    private function resolveTtlSeconds(\DateInterval|int|null $ttl): int
    {
        if ($ttl === null) {
            return 0;
        }

        if ($ttl instanceof \DateInterval) {
            $now = new \DateTimeImmutable();
            $seconds = $now->add($ttl)->getTimestamp() - time();
            return $seconds <= 0 ? -1 : $seconds;
        }

        return $ttl <= 0 ? -1 : $ttl;
    }
}
