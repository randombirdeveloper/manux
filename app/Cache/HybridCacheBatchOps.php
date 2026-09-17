<?php

declare(strict_types=1);

namespace App\Cache;

use DateInterval;

final class HybridCacheBatchOps
{
    public function getMultiple(iterable $keys, callable $getter, mixed $default = null): iterable
    {
        $res = [];
        foreach ($keys as $k) {
            $res[$k] = $getter((string)$k, $default);
        }
        return $res;
    }

    public function setMultiple(iterable $values, callable $setter, DateInterval|int|null $ttl = null): bool
    {
        foreach ($values as $k => $v) {
            $setter((string)$k, $v, $ttl);
        }
        return true;
    }

    public function deleteMultiple(iterable $keys, callable $deleter): bool
    {
        foreach ($keys as $k) {
            $deleter((string)$k);
        }
        return true;
    }

    public function remember(
        string $key,
        int $ttl,
        callable $callback,
        callable $has,
        callable $get,
        callable $set,
        bool $cacheNull = true,
        int $nullTtl = 30
    ): mixed {
        if ($has($key)) {
            return $get($key);
        }

        $fresh = $callback();
        if ($fresh === null && $cacheNull) {
            $set($key, HybridCacheManager::NULL_SENTINEL, $nullTtl);
            return null;
        }

        $set($key, $fresh, $ttl);
        return $fresh;
    }
}
