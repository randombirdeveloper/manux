<?php

declare(strict_types=1);

namespace App\Cache;

use Psr\SimpleCache\CacheInterface;

final class HybridCacheManager implements CacheInterface
{
    private array $memoryL1 = [];
    private CacheInterface $persistentL2;
    private array $activeTags = [];

    public function __construct(?CacheInterface $persistentL2 = null)
    {
        $this->persistentL2 = $persistentL2 ?? new Cache();
    }

    public function tags(array $tags): self
    {
        $clone = clone $this;
        $clone->activeTags = $tags;
        return $clone;
    }

    public function get(string $key, mixed $default = null): mixed
    {
        if (array_key_exists($key, $this->memoryL1)) {
            $item = $this->memoryL1[$key];
            if ($item['expires_at'] === 0 || time() <= $item['expires_at']) {
                return $item['value'];
            }
            unset($this->memoryL1[$key]);
        }

        $val = $this->persistentL2->get($key, null);
        if ($val !== null) {
            $this->memoryL1[$key] = [
                'value' => $val,
                'expires_at' => time() + 300,
            ];
            return $val;
        }

        return $default;
    }

    public function set(string $key, mixed $value, \DateInterval|int|null $ttl = null): bool
    {
        $seconds = 0;
        if ($ttl instanceof \DateInterval) {
            $now = new \DateTimeImmutable();
            $seconds = $now->add($ttl)->getTimestamp() - time();
        } elseif (is_int($ttl) && $ttl > 0) {
            $seconds = $ttl;
        }

        $this->memoryL1[$key] = [
            'value' => $value,
            'expires_at' => $seconds > 0 ? time() + $seconds : 0,
        ];

        if (!empty($this->activeTags) && method_exists($this->persistentL2, 'tags')) {
            return $this->persistentL2->tags($this->activeTags)->set($key, $value, $ttl);
        }

        return $this->persistentL2->set($key, $value, $ttl);
    }

    public function delete(string $key): bool
    {
        unset($this->memoryL1[$key]);
        return $this->persistentL2->delete($key);
    }

    public function clear(): bool
    {
        $this->memoryL1 = [];
        return $this->persistentL2->clear();
    }

    public function flushTags(array $tags): bool
    {
        $this->memoryL1 = [];
        if (method_exists($this->persistentL2, 'flushTags')) {
            return $this->persistentL2->flushTags($tags);
        }
        $this->persistentL2->clear();
        return true;
    }

    public function invalidateTags(array $tags): bool
    {
        return $this->flushTags($tags);
    }

    public function remember(string $key, int $ttl, callable $callback): mixed
    {
        $cached = $this->get($key);
        if ($cached !== null) {
            return $cached;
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
        return $this->get($key) !== null;
    }
}
