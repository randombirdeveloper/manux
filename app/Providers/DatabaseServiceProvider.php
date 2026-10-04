<?php

declare(strict_types=1);

namespace App\Providers;

use App\Application\Contracts\EntityStoreInterface;
use App\Core\Config;
use App\Core\Features\FeatureRegistry;
use App\Core\ServiceProvider;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Infrastructure\Validation\OrmValidationPresenceVerifier;
use App\Shared\Domain\Clock\ClockInterface;
use App\Shared\Infrastructure\Clock\SystemClock;
use App\Validation\ValidationPresenceVerifierInterface;

class DatabaseServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->container->singleton(ClockInterface::class, function () {
            return new SystemClock();
        });

        $this->container->singleton(\App\Database\DatabaseManager::class, function () {
            return new \App\Database\DatabaseManager();
        });

        $this->container->singleton(\App\Database\DatabaseManagerInterface::class, function () {
            return $this->container->get(\App\Database\DatabaseManager::class);
        });

        $this->container->singleton(Connection::class, function () {
            if (Connection::getSharedInstance() !== null) {
                return Connection::getSharedInstance();
            }
            $conn = $this->container->get(\App\Database\DatabaseManager::class)->connection();
            Connection::setSharedInstance($conn);
            return $conn;
        });

        $this->container->singleton(EntityManager::class, function () {
            return new EntityManager($this->container->get(Connection::class));
        });

        $this->container->singleton(EntityStoreInterface::class, function () {
            return $this->container->get(EntityManager::class);
        });

        $this->container->singleton(ValidationPresenceVerifierInterface::class, function () {
            return new OrmValidationPresenceVerifier($this->container->get(EntityStoreInterface::class));
        });

        FeatureRegistry::getDefaultInstance()->registerFeatures($this->container);
        \App\Infrastructure\Persistence\LegacyRepositoryAliasRegistrar::register($this->container);
        \App\Core\FileLoader::requireOnce(\App\Core\Path::app('Modules/module_aliases.php'));
    }

    public function boot(): void
    {
    }
}
