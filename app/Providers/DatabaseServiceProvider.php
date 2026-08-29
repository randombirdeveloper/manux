<?php

declare(strict_types=1);

namespace App\Providers;

use App\Application\Contracts\EntityStoreInterface;
use App\Application\Contracts\FailedJobRepositoryInterface;
use App\Application\Contracts\PageLayoutRepositoryInterface;
use App\Application\Contracts\OAuthIdentityRepositoryInterface;
use App\Application\Contracts\ReportRepositoryInterface;
use App\Application\Contracts\ThemeCustomizationRepositoryInterface;
use App\Core\ServiceProvider;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Infrastructure\Persistence\EntityFailedJobRepository;
use App\Infrastructure\Persistence\EntityOAuthIdentityRepository;
use App\Infrastructure\Persistence\EntityReportRepository;
use App\View\PageBuilder\LayoutManager;
use App\View\ThemeCustomizer;

class DatabaseServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->container->singleton(Connection::class, function () {
            $config = require __DIR__ . '/../../config/database.php';
            $default = $config['default'] ?? 'mariadb';
            $connConfig = $config['connections'][$default] ?? ($config['connections']['mariadb'] ?? []);
            return new Connection($connConfig);
        });

        $this->container->singleton(EntityManager::class, function () {

            $connection = $this->container->get(Connection::class);
            return new EntityManager($connection);
        });

        $this->container->singleton(EntityStoreInterface::class, function () {
            return $this->container->get(EntityManager::class);
        });

        $this->container->singleton(PageLayoutRepositoryInterface::class, function () {
            return new LayoutManager($this->container->get(Connection::class));
        });

        $this->container->singleton(ThemeCustomizationRepositoryInterface::class, function () {
            return new ThemeCustomizer($this->container->get(Connection::class));
        });

        $this->container->singleton(ReportRepositoryInterface::class, function () {
            return new EntityReportRepository($this->container->get(EntityStoreInterface::class));
        });

        $this->container->singleton(FailedJobRepositoryInterface::class, function () {
            return new EntityFailedJobRepository($this->container->get(EntityStoreInterface::class));
        });

        $this->container->singleton(OAuthIdentityRepositoryInterface::class, function () {
            return new EntityOAuthIdentityRepository($this->container->get(EntityStoreInterface::class));
        });
    }

    public function boot(): void
    {

    }
}
