<?php

declare(strict_types=1);

namespace App\Providers;

use App\Application\Contracts\EntityStoreInterface;
use App\Core\Path;
use App\Core\ServiceProvider;
use App\Database\Connection;
use App\Database\DatabaseManager;
use App\Database\DatabaseManagerInterface;
use App\Database\EntityManager;
use App\Infrastructure\Persistence\LegacyRepositoryAliasRegistrar;
use App\Infrastructure\Validation\OrmValidationPresenceVerifier;
use App\Shared\Domain\Clock\ClockInterface;
use App\Shared\Infrastructure\Clock\SystemClock;
use App\Validation\ValidationPresenceVerifierInterface;
use Framework\Contracts\Extension\RegistrationContext;
use Framework\Engine\ExtensionRegistrationContext;

class DatabaseServiceProvider extends ServiceProvider
{
    public function register(?RegistrationContext $context = null): void
    {
        if ($context instanceof \App\Core\Container) {
            $this->container = $context;
        }

        $this->container->singleton(ClockInterface::class, function () {
            return new SystemClock();
        });

        $this->container->singleton(DatabaseManager::class, function () {
            return new DatabaseManager();
        });

        $this->container->singleton(DatabaseManagerInterface::class, function () {
            return $this->container->get(DatabaseManager::class);
        });

        $this->container->singleton(Connection::class, function () {
            if (Connection::getSharedInstance() !== null) {
                return Connection::getSharedInstance();
            }
            $conn = $this->container->get(DatabaseManager::class)->connection();
            Connection::setSharedInstance($conn);
            return $conn;
        });

        $this->container->singleton(EntityManager::class, function () {
            return new EntityManager($this->container->get(Connection::class));
        });

        $this->container->singleton(EntityStoreInterface::class, function () {
            return $this->container->get(EntityManager::class);
        });

        $this->container->singleton(\App\Application\Contracts\EntityReaderPortInterface::class, function () {
            return $this->container->get(EntityManager::class);
        });

        $this->container->singleton(\App\Application\Contracts\EntityWriterPortInterface::class, function () {
            return $this->container->get(EntityManager::class);
        });

        $this->container->singleton(\App\Application\Contracts\PivotGatewayPortInterface::class, function () {
            return $this->container->get(EntityManager::class);
        });

        $this->container->singleton(ValidationPresenceVerifierInterface::class, function () {
            return new OrmValidationPresenceVerifier($this->container->get(EntityStoreInterface::class));
        });

        $regContext = $context ?? ($this->container instanceof \App\Core\Container ? new ExtensionRegistrationContext($this->container, 'platform_database', Path::app()) : null);
        if ($regContext instanceof RegistrationContext) {
            \App\Modules\Forum\Infrastructure\Persistence\ForumRepositoryRegistrar::register($regContext);
            \App\Modules\Discovery\Infrastructure\Persistence\DiscoveryRepositoryRegistrar::register($regContext);
            \App\Modules\IdentityAccess\Infrastructure\Persistence\IdentityAccessRepositoryRegistrar::register($regContext);
            \App\Modules\Engagement\Infrastructure\Persistence\EngagementRepositoryRegistrar::register($regContext);
            \App\Modules\Messaging\Infrastructure\Persistence\MessagingRepositoryRegistrar::register($regContext);
            \App\Modules\Moderation\Infrastructure\Persistence\ModerationRepositoryRegistrar::register($regContext);
            \App\Modules\Experience\Infrastructure\Persistence\ExperienceRepositoryRegistrar::register($regContext);
            \App\Modules\Operations\Infrastructure\Persistence\OperationsRepositoryRegistrar::register($regContext);
            LegacyRepositoryAliasRegistrar::register($regContext);
        }

        if (file_exists(Path::app('Modules/module_aliases.php'))) {
            \App\Core\FileLoader::requireOnce(Path::app('Modules/module_aliases.php'));
        }
    }

    public function boot(?\Framework\Contracts\Extension\RuntimeContext $context = null): void
    {
    }
}
