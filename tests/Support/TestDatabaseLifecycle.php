<?php

declare(strict_types=1);

namespace Tests\Support;

use App\Core\Container;
use App\Application\Contracts\EntityStoreInterface;
use App\Application\Contracts\FailedJobRepositoryInterface;
use App\Application\Contracts\PageLayoutRepositoryInterface;
use App\Application\Contracts\OAuthIdentityRepositoryInterface;
use App\Application\Contracts\PrincipalAuthorizationInterface;
use App\Application\Contracts\ReportRepositoryInterface;
use App\Application\Contracts\ThemeCustomizationRepositoryInterface;
use App\Application\Contracts\SessionAuthenticatorInterface;
use App\Auth\Contracts\PermissionCheckerInterface;
use App\Auth\RbacEngine;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Infrastructure\Authorization\EntityManagerPrincipalAuthorization;
use App\Infrastructure\Http\PhpSessionAuthenticator;
use App\Infrastructure\Persistence\EntityFailedJobRepository;
use App\Infrastructure\Persistence\EntityOAuthIdentityRepository;
use App\Infrastructure\Persistence\EntityReportRepository;
use App\View\PageBuilder\LayoutManager;
use App\View\ThemeCustomizer;
use App\Queue\JobSerializerInterface;
use App\Queue\PhpJobSerializer;
use RuntimeException;

final class TestDatabaseLifecycle
{
    private int $sequence = 0;

    public function __construct(
        private readonly string $fixturePath,
        private readonly string $databaseDirectory
    ) {
    }

    public function reset(): string
    {
        Container::setInstance(null);
        \App\Plugins\PluginManager::setStaticInstance(null);
        $this->resetSession();
        \App\Events\Hook::clearHooks();
        gc_collect_cycles();

        if ($this->sequence > 0) {
            $prev = $this->databaseDirectory . DIRECTORY_SEPARATOR . 'database-' . $this->sequence . '.sqlite';
            if (is_file($prev)) {
                @unlink($prev);
            }
        }

        $this->sequence++;
        $databasePath = $this->databaseDirectory . DIRECTORY_SEPARATOR . 'database-' . $this->sequence . '.sqlite';

        if (!is_file($this->fixturePath) || filesize($this->fixturePath) === 0) {
            $dir = dirname($this->fixturePath);
            if (!is_dir($dir)) {
                @mkdir($dir, 0775, true);
            }
            touch($this->fixturePath);
            $conn = new Connection(['driver' => 'sqlite', 'database' => $this->fixturePath]);
            (new \App\Database\MigrationRunner($conn))->runUp();
            (new \Database\Seeders\DatabaseSeeder())->run(new EntityManager($conn));
            unset($conn);
        }

        if (!copy($this->fixturePath, $databasePath)) {
            throw new RuntimeException('tests.database.fixture_copy_failed');
        }

        $_ENV['DB_DATABASE'] = $databasePath;
        putenv('DB_DATABASE=' . $databasePath);

        $container = new Container();
        $connection = new Connection(['driver' => 'sqlite', 'database' => $databasePath]);
        $entityManager = new EntityManager($connection);
        $container->instance(Connection::class, $connection);
        $container->instance(EntityManager::class, $entityManager);
        $container->instance(EntityStoreInterface::class, $entityManager);
        $databasePageLayoutRepository = new \App\Modules\Experience\Infrastructure\Persistence\DatabasePageLayoutRepository($connection);
        $container->instance(PageLayoutRepositoryInterface::class, $databasePageLayoutRepository);
        $container->instance(\App\Modules\Experience\Domain\Repository\PageLayoutRepositoryInterface::class, $databasePageLayoutRepository);
        $databaseThemeCustomizationRepository = new \App\Modules\Experience\Infrastructure\Persistence\DatabaseThemeCustomizationRepository($connection);
        $container->instance(ThemeCustomizationRepositoryInterface::class, $databaseThemeCustomizationRepository);
        $container->instance(\App\Modules\Experience\Domain\Repository\ThemeCustomizationRepositoryInterface::class, $databaseThemeCustomizationRepository);
        $container->instance(\App\Storage\FilesystemInterface::class, new \App\Storage\LocalDriver(dirname(__DIR__, 2) . '/public/uploads'));
        $container->instance(ReportRepositoryInterface::class, new EntityReportRepository($entityManager));
        $container->instance(FailedJobRepositoryInterface::class, new EntityFailedJobRepository($entityManager));
        $oauthIdentities = new EntityOAuthIdentityRepository($entityManager);
        $container->instance(OAuthIdentityRepositoryInterface::class, $oauthIdentities);
        $container->instance(\App\Application\Auth\OAuthAccountLinker::class, new \App\Application\Auth\OAuthAccountLinker(
            new \App\Infrastructure\Persistence\EntityManagerUserRepository($entityManager),
            new \App\Infrastructure\Persistence\EntityManagerRoleRepository($entityManager),
            $oauthIdentities,
            $entityManager
        ));
        $queueConfig = require dirname(__DIR__, 2) . '/config/queue.php';
        $container->instance(JobSerializerInterface::class, new PhpJobSerializer($queueConfig['allowed_jobs'] ?? []));
        $container->instance(\App\Notifications\MailerInterface::class, new \App\Notifications\Drivers\DisabledMailer());
        $permissions = new RbacEngine(
            new \App\Infrastructure\Persistence\EntityManagerRoleRepository($entityManager),
            new \App\Infrastructure\Persistence\EntityManagerPermissionRepository($entityManager),
            new \App\Modules\IdentityAccess\Infrastructure\Persistence\DatabaseRolePermissionRepository($entityManager)
        );
        $authorization = new EntityManagerPrincipalAuthorization($entityManager, $permissions);
        $container->instance(RbacEngine::class, $permissions);
        $container->instance(PermissionCheckerInterface::class, $permissions);
        $container->instance(PrincipalAuthorizationInterface::class, $authorization);
        $container->instance(SessionAuthenticatorInterface::class, new PhpSessionAuthenticator());
        $httpClient = new \App\Infrastructure\Http\CurlHttpClient();
        $container->instance(\App\Application\Contracts\HttpClientInterface::class, $httpClient);
        $container->instance(\App\Auth\Contracts\OAuthProviderResolverInterface::class, new \App\Infrastructure\OAuth\DefaultOAuthProviderResolver($httpClient));
        $container->instance(\App\Application\Contracts\ThemeMarketplaceProviderInterface::class, new \App\View\Theme\ThemeMarketplaceClient(null, $httpClient));
        $container->instance(\App\Application\Contracts\SystemMetricsProviderInterface::class, new \App\Infrastructure\Services\DefaultSystemMetricsProvider($connection));
        $container->instance(\App\Application\Contracts\FirewallManagerInterface::class, new \App\Infrastructure\Services\DefaultFirewallManager($connection));
        $container->instance(\App\Application\Contracts\MaintenanceManagerInterface::class, new \App\Infrastructure\Services\DefaultMaintenanceManager($connection));
        $container->instance(\App\Application\Contracts\MediaManagerInterface::class, new \App\Infrastructure\Services\DefaultMediaManager($connection));
        $container->instance(\App\Application\Contracts\AnnouncementRepositoryInterface::class, new \App\Infrastructure\Services\DefaultAnnouncementRepository($connection));
        $container->instance(\App\Application\Contracts\SpotlightSearchProviderInterface::class, new \App\Infrastructure\Services\DefaultSpotlightSearchProvider($connection));
        $container->singleton(\App\Plugins\PluginManager::class, function () use ($container, $connection) {
            $pm = new \App\Plugins\PluginManager($container, $connection);
            $pm->loadPlugins();
            $pm->bootPlugins();
            return $pm;
        });
        (new \App\Providers\DatabaseServiceProvider($container))->register();
        (new \App\Providers\CqrsServiceProvider($container))->register();

        return $databasePath;
    }

    public function clean(): void
    {
        Container::setInstance(null);
        gc_collect_cycles();

        $paths = glob($this->databaseDirectory . DIRECTORY_SEPARATOR . '*');

        if ($paths !== false) {
            foreach ($paths as $path) {
                if (is_file($path)) {
                    @unlink($path);
                }
            }
        }

        if (is_dir($this->databaseDirectory)) {
            @rmdir($this->databaseDirectory);
        }
    }

    private function resetSession(): void
    {
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }

        $_SESSION = [];
    }
}
