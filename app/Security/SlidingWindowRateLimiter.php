<?php

declare(strict_types=1);

namespace App\Security;

use App\Cache\Cache;

class SlidingWindowRateLimiter implements RateLimiterInterface
{
    private Cache $cache;

    public function __construct(?Cache $cache = null)
    {
        $this->cache = $cache ?? new Cache();
    }

    public function tooManyAttempts(string $key, int $maxAttempts): bool
    {
        return $this->attempts($key) >= $maxAttempts;
    }

    public function hit(string $key, int $decaySeconds = 60): int
    {
        $hits = $this->attempts($key) + 1;
        $this->cache->set('rl_' . md5($key), $hits, $decaySeconds);
        $this->cache->set('rl_timer_' . md5($key), time() + $decaySeconds, $decaySeconds);
        return $hits;
    }

    public function attempts(string $key): int
    {
        return (int)$this->cache->get('rl_' . md5($key), 0);
    }

    public function resetAttempts(string $key): bool
    {
        return $this->cache->delete('rl_' . md5($key)) && $this->cache->delete('rl_timer_' . md5($key));
    }

    public function availableIn(string $key, int $decaySeconds = 60): int
    {
        $timer = (int)$this->cache->get('rl_timer_' . md5($key), 0);
        if ($timer === 0) {
            return 0;
        }
        return max(0, $timer - time());
    }
}
