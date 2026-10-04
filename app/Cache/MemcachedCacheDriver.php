<?php

declare(strict_types=1);

namespace App\Cache;

use Psr\SimpleCache\CacheInterface;
use Memcached;

class MemcachedCacheDriver implements CacheInterface
{
    private mixed $memcached;
    private array $activeTags = [];

    public function __construct(array $config = [])
    {
        $host = $config['host'] ?? '127.0.0.1';
        $port = (int)($config['port'] ?? 11211);

        if (class_exists(\Memcached::class)) {
            try {
                $this->memcached = new Memcached();
                $this->memcached->addServer($host, $port);
            } catch (\Throwable $e) {
                $this->memcached = null;
            }
        } else {
            $this->memcached = null;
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
        if (!$this->memcached) {
            return $default;
        }

        $val = $this->memcached->get("cache:{$key}");
        if ($this->memcached->getResultCode() === Memcached::RES_NOTFOUND || $val === false) {
            return $default;
        }

        $data = @unserialize($val, ['allowed_classes' => CacheClassWhitelist::classes()]);
        return $data !== false ? $data : $default;
    }

    public function set(string $key, mixed $value, \DateInterval|int|null $ttl = null): bool
    {
        if (!$this->memcached) {
            return false;
        }

        if ($ttl !== null) {
            $seconds = 0;
            if ($ttl instanceof \DateInterval) {
                $now = new \DateTimeImmutable();
                $seconds = $now->add($ttl)->getTimestamp() - time();
            } elseif (is_int($ttl)) {
                $seconds = $ttl;
            }

            if ($seconds <= 0) {
                return $this->delete($key);
            }
        } else {
            $seconds = 0;
        }

        $serialized = serialize($value);
        $res = $this->memcached->set("cache:{$key}", $serialized, $seconds);

        if ($res && !empty($this->activeTags)) {
            foreach ($this->activeTags as $tag) {
                $taggedKeys = $this->getTagKeys($tag);
                $taggedKeys[] = "cache:{$key}";
                $this->memcached->set("tag:{$tag}", serialize(array_unique($taggedKeys)));
            }
        }

        return (bool)$res;
    }

    public function delete(string $key): bool
    {
        if (!$this->memcached) {
            return false;
        }
        return (bool)$this->memcached->delete("cache:{$key}");
    }

    public function clear(): bool
    {
        if (!$this->memcached) {
            return false;
        }
        return (bool)$this->memcached->flush();
    }

    public function flushTags(array $tags): bool
    {
        if (!$this->memcached) {
            return false;
        }

        foreach ($tags as $tag) {
            $keys = $this->getTagKeys($tag);
            foreach ($keys as $k) {
                $this->memcached->delete($k);
            }
            $this->memcached->delete("tag:{$tag}");
        }

        return true;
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

    private function getTagKeys(string $tag): array
    {
        if (!$this->memcached) {
            return [];
        }
        $val = $this->memcached->get("tag:{$tag}");
        if (!$val) {
            return [];
        }
        $arr = @unserialize($val, ['allowed_classes' => false]);
        return is_array($arr) ? $arr : [];
    }
}
