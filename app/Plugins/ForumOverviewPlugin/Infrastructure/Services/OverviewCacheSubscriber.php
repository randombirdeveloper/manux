<?php

declare(strict_types=1);

namespace App\Plugins\ForumOverviewPlugin\Infrastructure\Services;

use App\Cache\Cache;
use Psr\SimpleCache\CacheInterface;

final class OverviewCacheSubscriber
{
    private static array $inMemoryVersions = [];
    private ?CacheInterface $cache;

    public function __construct(?CacheInterface $cache = null)
    {
        if ($cache !== null) {
            $this->cache = $cache;
        } elseif (function_exists('app') && app()->has(CacheInterface::class)) {
            $this->cache = app(CacheInterface::class);
        } else {
            $this->cache = new Cache();
        }
    }

    public function handle(object $event): void
    {
        $tenantKey = 'default';
        if (property_exists($event, 'tenant_id') && is_string($event->tenant_id) && $event->tenant_id !== '') {
            $tenantKey = $event->tenant_id;
        }
        $this->incrementTenantVersion($tenantKey);
    }

    public function incrementTenantVersion(string $tenantKey = 'default'): void
    {
        $current = $this->getTenantVersion($tenantKey);
        $next = $current + 1;

        self::$inMemoryVersions[$tenantKey] = $next;

        if ($this->cache !== null) {
            try {
                $this->cache->set("forum_overview:version:{$tenantKey}", $next, 86400 * 30);
            } catch (\Throwable $e) {
                self::$inMemoryVersions[$tenantKey] = $next;
            }
        }
    }

    public function getTenantVersion(string $tenantKey = 'default'): int
    {
        if (isset(self::$inMemoryVersions[$tenantKey])) {
            return self::$inMemoryVersions[$tenantKey];
        }

        if ($this->cache !== null) {
            try {
                $val = $this->cache->get("forum_overview:version:{$tenantKey}");
                if (is_numeric($val)) {
                    $v = (int)$val;
                    self::$inMemoryVersions[$tenantKey] = $v;
                    return $v;
                }
            } catch (\Throwable $e) {
                self::$inMemoryVersions[$tenantKey] = 1;
                return 1;
            }
        }

        self::$inMemoryVersions[$tenantKey] = 1;
        return 1;
    }

    public static function resetVersions(): void
    {
        self::$inMemoryVersions = [];
    }
}
