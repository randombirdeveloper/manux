<?php

declare(strict_types=1);

namespace App\Providers;

use App\Application\Contracts\EntityStoreInterface;
use App\Application\Contracts\HttpClientInterface;
use App\Core\ServiceProvider;
use App\Logging\Logger;
use App\Search\MeilisearchDriver;
use App\Search\SearchManager;

class SearchServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->container->singleton(SearchManager::class, function () {
            $config = require __DIR__ . '/../../config/search.php';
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
                $fallbackToSql
            );
        });
    }
}
