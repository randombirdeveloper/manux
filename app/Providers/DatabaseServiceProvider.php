<?php

declare(strict_types=1);

namespace App\Providers;

use App\Core\ServiceProvider;
use App\Database\Connection;
use App\Database\EntityManager;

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
    }

    public function boot(): void
    {

    }
}

