<?php

declare(strict_types=1);

namespace App\Providers;

use App\Application\Contracts\EntityStoreInterface;
use App\Application\Contracts\HttpClientInterface;
use App\Application\Contracts\SearchFallbackInterface;
use App\Application\Contracts\SearchQueryRecorderInterface;
use App\Core\ServiceProvider;
use App\Database\Connection;
use App\Infrastructure\Services\DatabaseSearchFallback;
use App\Logging\Logger;
use App\Search\MeilisearchDriver;
use App\Search\SearchManager;

class SearchServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->container->singleton(SearchFallbackInterface::class, function () {
            return new DatabaseSearchFallback($this->container->get(Connection::class));
        });

        $this->container->singleton(SearchManager::class, function () {
            $config = (array) \App\Core\Config::get('search', []);
            $driverName = $config['default'] ?? 'sql';
            $driverConfig = $config['drivers'][$driverName] ?? [];
            $fallbackToSql = ($config['fallback_to_sql'] ?? false) === true || $driverName === 'sql';
            $driver = $driverName === 'meilisearch'
                ? new MeilisearchDriver(
                    is_array($driverConfig) ? $driverConfig : [],
                    $this->container->get(HttpClientInterface::class),
                    $this->container->get(Logger::class)
                )
                : null;

            return new SearchManager(
                $driver,
                $this->container->get(EntityStoreInterface::class),
                $this->container->get(Logger::class),
                $fallbackToSql,
                $this->container->get(SearchFallbackInterface::class),
                $this->container->has(SearchQueryRecorderInterface::class) ? $this->container->get(SearchQueryRecorderInterface::class) : null
            );
        });

        $this->container->singleton(\App\Application\Contracts\InstantSearchProviderInterface::class, function () {
            return new \App\Infrastructure\Services\DefaultInstantSearchProvider(
                $this->container->has(SearchManager::class) ? $this->container->get(SearchManager::class) : null,
                $this->container->get(\App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface::class),
                $this->container->has(\App\Modules\Forum\Domain\Repository\CategoryRepositoryInterface::class) ? $this->container->get(\App\Modules\Forum\Domain\Repository\CategoryRepositoryInterface::class) : null,
                $this->container->has(\App\Domain\Repositories\UserRepositoryInterface::class) ? $this->container->get(\App\Domain\Repositories\UserRepositoryInterface::class) : null
            );
        });

        $this->container->singleton(\App\Application\Contracts\SpotlightSearchProviderInterface::class, function () {
            return new \App\Infrastructure\Services\DefaultSpotlightSearchProvider(
                $this->container->get(\App\Modules\IdentityAccess\Domain\Repository\UserRepositoryInterface::class),
                $this->container->get(\App\I18n\Translator::class),
                $this->container->has(\Psr\Log\LoggerInterface::class) ? $this->container->get(\Psr\Log\LoggerInterface::class) : null,
                $this->container->get(\App\Modules\Forum\Domain\Repository\ThreadRepositoryInterface::class),
                $this->container->get(\App\Modules\Forum\Domain\Repository\CategoryRepositoryInterface::class),
                $this->container->get(\App\Modules\IdentityAccess\Domain\Repository\RoleRepositoryInterface::class)
            );
        });
    }
}
