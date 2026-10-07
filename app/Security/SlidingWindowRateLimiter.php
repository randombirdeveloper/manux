<?php

declare(strict_types=1);

namespace App\Security;

use Psr\SimpleCache\CacheInterface;
use App\Cache\Cache;

class SlidingWindowRateLimiter
{
    private CacheInterface $cache;

    public function __construct(?CacheInterface $cache = null)
    {
        $this->cache = $cache ?? new Cache();
    }

    public function attempts(string $key, int $decaySeconds = 60): int
    {
        $now = time();
        $cacheKey = 'sliding_rate_' . md5($key);
        $timestamps = $this->cache->get($cacheKey, []);

        if (!is_array($timestamps)) {
            return 0;
        }

        $cutoff = $now - $decaySeconds;
        $validTimestamps = array_filter($timestamps, fn ($ts) => is_numeric($ts) && (int)$ts > $cutoff);

        return count($validTimestamps);
    }

    public function hit(string $key, int $decaySeconds = 60): int
    {
        $now = time();
        $cacheKey = 'sliding_rate_' . md5($key);
        $timestamps = $this->cache->get($cacheKey, []);

        if (!is_array($timestamps)) {
            $timestamps = [];
        }

        $cutoff = $now - $decaySeconds;
        $validTimestamps = array_values(array_filter($timestamps, fn ($ts) => is_numeric($ts) && (int)$ts > $cutoff));
        $validTimestamps[] = $now;

        $this->cache->set($cacheKey, $validTimestamps, $decaySeconds);

        return count($validTimestamps);
    }

    public function tooManyAttempts(string $key, int $maxAttempts, int $decaySeconds = 60): bool
    {
        return $this->attempts($key, $decaySeconds) >= $maxAttempts;
    }

    public function resetAttempts(string $key): void
    {
        $cacheKey = 'sliding_rate_' . md5($key);
        $this->cache->delete($cacheKey);
    }

    public function attempt(string $key, int $maxAttempts, int $decaySeconds): array
    {
        $now = time();
        $cacheKey = 'sliding_rate_' . md5($key);
        $timestamps = $this->cache->get($cacheKey, []);

        if (!is_array($timestamps)) {
            $timestamps = [];
        }

        $cutoff = $now - $decaySeconds;
        $validTimestamps = array_filter($timestamps, fn ($ts) => is_numeric($ts) && (int)$ts > $cutoff);

        $currentAttempts = count($validTimestamps);
        $allowed = $currentAttempts < $maxAttempts;

        if ($allowed) {
            $validTimestamps[] = $now;
            $currentAttempts++;
            $this->cache->set($cacheKey, array_values($validTimestamps), $decaySeconds);
        }

        $remaining = max(0, $maxAttempts - $currentAttempts);
        $resetTime = $now + $decaySeconds;

        return [
            'allowed' => $allowed,
            'limit' => $maxAttempts,
            'remaining' => $remaining,
            'reset' => $resetTime,
        ];
    }
}
