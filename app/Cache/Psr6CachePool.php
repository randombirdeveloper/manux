<?php

declare(strict_types=1);

namespace App\Cache;

use Psr\Cache\CacheItemInterface;
use Psr\Cache\CacheItemPoolInterface;
use Psr\SimpleCache\CacheInterface;

class Psr6CachePool implements CacheItemPoolInterface
{
    private CacheInterface $simpleCache;
    private array $deferred = [];

    public function __construct(?CacheInterface $simpleCache = null)
    {
        $this->simpleCache = $simpleCache ?? new Cache();
    }

    public function getItem(string $key): CacheItemInterface
    {
        if (isset($this->deferred[$key])) {
            $item = $this->deferred[$key];
            if ($item instanceof CacheItemInterface) {
                return clone $item;
            }
        }

        $val = $this->simpleCache->get($key, null);
        $isHit = $val !== null;

        return new Psr6CacheItem($key, $val, $isHit);
    }

    public function getItems(array $keys = []): iterable
    {
        $items = [];
        foreach ($keys as $key) {
            $items[$key] = $this->getItem((string)$key);
        }
        return $items;
    }

    public function hasItem(string $key): bool
    {
        if (isset($this->deferred[$key])) {
            return true;
        }
        return $this->simpleCache->has($key);
    }

    public function clear(): bool
    {
        $this->deferred = [];
        return $this->simpleCache->clear();
    }

    public function deleteItem(string $key): bool
    {
        unset($this->deferred[$key]);
        return $this->simpleCache->delete($key);
    }

    public function deleteItems(array $keys): bool
    {
        foreach ($keys as $key) {
            unset($this->deferred[$key]);
        }
        return $this->simpleCache->deleteMultiple($keys);
    }

    public function save(CacheItemInterface $item): bool
    {
        $ttl = null;
        if ($item instanceof Psr6CacheItem) {
            $exp = $item->getExpiration();
            if ($exp !== null) {
                $ttl = max(0, $exp->getTimestamp() - time());
            }
        }
        return $this->simpleCache->set($item->getKey(), $item->get(), $ttl);
    }

    public function saveDeferred(CacheItemInterface $item): bool
    {
        $this->deferred[$item->getKey()] = $item;
        return true;
    }

    public function commit(): bool
    {
        $success = true;
        foreach ($this->deferred as $item) {
            if (!$this->save($item)) {
                $success = false;
            }
        }
        $this->deferred = [];
        return $success;
    }
}
