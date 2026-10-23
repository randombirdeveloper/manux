<?php

declare(strict_types=1);

namespace App\Providers;

use App\Cache\ArrayCache;
use App\Cache\Cache;
use App\Cache\HybridCacheManager;
use App\Core\Config;
use App\Core\ServiceProvider;
use Psr\SimpleCache\CacheInterface;

final class CacheServiceProvider extends ServiceProvider
{
    public function register(?\Framework\Contracts\Extension\RegistrationContext $context = null): void
    {
        if ($context instanceof \App\Core\Container) {
            $this->container = $context;
        }
        $this->container->singleton(CacheInterface::class, function () {
            $driver = (string)(Config::get('cache.default', $_ENV['CACHE_DRIVER'] ?? 'file'));
            $l2 = match ($driver) {
                'array' => new ArrayCache(),
                default => new Cache(),
            };

            return new HybridCacheManager($l2);
        });

        $this->container->singleton(HybridCacheManager::class, fn () => $this->container->get(CacheInterface::class));
        $this->container->singleton(Cache::class, fn () => new Cache());
    }

    public function boot(?\Framework\Contracts\Extension\RuntimeContext $context = null): void
    {
    }
}
