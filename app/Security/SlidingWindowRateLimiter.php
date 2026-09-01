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

    public function attempt(string $key, int $maxAttempts, int $decaySeconds): array
    {
        $now = time();
        $cacheKey = 'sliding_rate_' . md5($key);
        $timestamps = $this->cache->get($cacheKey, []);

        if (!is_array($timestamps)) {
            $timestamps = [];
        }

        $cutoff = $now - $decaySeconds;
        $validTimestamps = array_filter($timestamps, fn($ts) => is_numeric($ts) && (int)$ts > $cutoff);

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
