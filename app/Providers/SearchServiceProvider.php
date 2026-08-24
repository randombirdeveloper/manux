<?php

declare(strict_types=1);

namespace App\Providers;

use App\Core\ServiceProvider;
use App\Search\MeilisearchDriver;
use App\Search\SearchManager;

class SearchServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->container->singleton(SearchManager::class, function () {
            $config = require __DIR__ . '/../../config/search.php';
            $driverName = $config['default'] ?? 'meilisearch';
            $driverConfig = $config['drivers'][$driverName] ?? [];

            $driver = new MeilisearchDriver($driverConfig);
            return new SearchManager($driver);
        });
    }
}

