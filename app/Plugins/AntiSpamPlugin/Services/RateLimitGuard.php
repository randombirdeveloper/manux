<?php

declare(strict_types=1);

namespace App\Plugins\AntiSpamPlugin\Services;

use App\Cache\Cache;
use Psr\SimpleCache\CacheInterface;

final class RateLimitGuard
{
    private CacheInterface $cache;

    public function __construct(?CacheInterface $cache = null)
    {
        $this->cache = $cache ?? new Cache();
    }

    public function check(string $identifier, string $action, int $maxAttempts = 10, int $decaySeconds = 60): bool
    {
        $key = 'rate_limit:' . md5("{$action}:{$identifier}");
        $current = (int)$this->cache->get($key, 0);

        if ($current >= $maxAttempts) {
            return false;
        }

        $this->cache->set($key, $current + 1, $decaySeconds);
        return true;
    }

    public function checkIp(string $ip, int $maxAttempts = 60): bool
    {
        return $this->check($ip, 'ip_req', $maxAttempts);
    }

    public function getRemainingAttempts(string $identifier, string $action, int $maxAttempts = 10): int
    {
        $key = 'rate_limit:' . md5("{$action}:{$identifier}");
        $current = (int)$this->cache->get($key, 0);
        return max(0, $maxAttempts - $current);
    }

    public function reset(string $identifier, string $action): void
    {
        $key = 'rate_limit:' . md5("{$action}:{$identifier}");
        $this->cache->delete($key);
    }
}
