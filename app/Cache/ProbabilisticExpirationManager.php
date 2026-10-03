<?php

declare(strict_types=1);

namespace App\Cache;

use Psr\SimpleCache\CacheInterface;

final class ProbabilisticExpirationManager
{
    public function __construct(
        private readonly CacheInterface $cache,
        private readonly float $defaultBeta = 1.0
    ) {
    }

    public function remember(
        string $key,
        int $ttl,
        callable $callback,
        ?float $beta = null
    ): mixed {
        $metaKey = '_xfetch_meta_' . $key;
        $cachedValue = $this->cache->get($key);
        $cachedMeta = $this->cache->get($metaKey);

        $effectiveBeta = $beta ?? $this->defaultBeta;

        if ($cachedValue !== null && is_array($cachedMeta)) {
            $delta = (float)($cachedMeta['delta'] ?? 0.1);
            $expiry = (int)($cachedMeta['expiry'] ?? (time() + $ttl));
            $remainingTtl = max(0, $expiry - time());

            $random = (float)mt_rand(1, 1000000) / 1000000.0;
            $shouldEarlyRecompute = (-$effectiveBeta * $delta * log($random)) >= $remainingTtl;

            if (!$shouldEarlyRecompute) {
                return $cachedValue;
            }
        }

        $startTime = microtime(true);
        $computedValue = $callback();
        $duration = microtime(true) - $startTime;

        $this->cache->set($key, $computedValue, $ttl);
        $this->cache->set($metaKey, [
            'delta' => max(0.01, $duration),
            'expiry' => time() + $ttl,
        ], $ttl);

        return $computedValue;
    }

    public function getCache(): CacheInterface
    {
        return $this->cache;
    }
}
