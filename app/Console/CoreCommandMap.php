<?php

declare(strict_types=1);

namespace App\Console;

use App\Console\Commands\AutoCloseThreadsCommand;
use App\Console\Commands\BackfillThreadSlugsCommand;
use App\Console\Commands\BackupCommand;
use App\Console\Commands\BackupVerifyCommand;
use App\Console\Commands\BenchmarkSeedCommand;
use App\Console\Commands\CacheClearCommand;
use App\Console\Commands\CacheStatsCommand;
use App\Console\Commands\CompileThemeCssCommand;
use App\Console\Commands\ConfigCacheCommand;
use App\Console\Commands\ConfigClearCommand;
use App\Console\Commands\ConfigValidateCommand;
use App\Console\Commands\ContainerCacheCommand;
use App\Console\Commands\ContainerClearCommand;
use App\Console\Commands\DatabaseTransferCommand;
use App\Console\Commands\DbImportSqliteCommand;
use App\Console\Commands\DbMigrateCommand;
use App\Console\Commands\DbQueryLogCommand;
use App\Console\Commands\DbRollbackCommand;
use App\Console\Commands\DbSchemaInspectCommand;
use App\Console\Commands\DebugContainerCommand;
use App\Console\Commands\DebugRoutesCommand;
use App\Console\Commands\DevWatchCommand;
use App\Console\Commands\DoctorCommand;
use App\Console\Commands\ExportLayoutCommand;
use App\Console\Commands\ExtensionCatalogBuildCommand;
use App\Console\Commands\ExtensionMigrateCommand;
use App\Console\Commands\FeedReindexCommand;
use App\Console\Commands\GenerateApiDocsCommand;
use App\Console\Commands\HealthCheckCommand;
use App\Console\Commands\HostingCronCommand;
use App\Console\Commands\ImportLayoutCommand;
use App\Console\Commands\MakeCommandCommand;
use App\Console\Commands\MakeControllerCommand;
use App\Console\Commands\MakeEntityCommand;
use App\Console\Commands\MakeMiddlewareCommand;
use App\Console\Commands\MakeMigrationCommand;
use App\Console\Commands\MakePluginCommand;
use App\Console\Commands\ManifestAuditCommand;
use App\Console\Commands\MigrateDryRunCommand;
use App\Console\Commands\MigrateToV2Command;
use App\Console\Commands\MonitorCheckCommand;
use App\Console\Commands\OutboxWorkCommand;
use App\Console\Commands\PluginCommand;
use App\Console\Commands\PrivacyExportCommand;
use App\Console\Commands\PrivacyPurgeCommand;
use App\Console\Commands\PublishScheduledContentCommand;
use App\Console\Commands\QueueRetryCommand;
use App\Console\Commands\QueueWorkCommand;
use App\Console\Commands\ReleaseBuildCommand;
use App\Console\Commands\ReleaseValidateCommand;
use App\Console\Commands\ReleaseVersionCommand;
use App\Console\Commands\RouteCacheCommand;
use App\Console\Commands\RouteClearCommand;
use App\Console\Commands\RoutesExportCommand;
use App\Console\Commands\RoutesVerifyCommand;
use App\Console\Commands\ScheduleRunCommand;
use App\Console\Commands\ScheduleWorkCommand;
use App\Console\Commands\SearchReindexCommand;
use App\Console\Commands\SeedCommand;
use App\Console\Commands\Theme\ThemeActivateCommand;
use App\Console\Commands\Theme\ThemeBuildCommand;
use App\Console\Commands\Theme\ThemeMakeCommand;
use App\Console\Commands\Theme\ThemeValidateCommand;
use App\Cache\Cache;
use App\Core\Container;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\Database\QueryProfiler;
use App\I18n\Translator;
use App\Infrastructure\Persistence\Metadata\EntityMetadataRegistry;
use App\Infrastructure\Persistence\SchemaDriftInspector;
use App\Queue\JobSerializerInterface;
use App\Queue\QueueInterface;
use App\Search\SearchManager;

final class CoreCommandMap
{
    public static function registerDefaults(CommandRegistry $registry, Container $container, Translator $translator): void
    {
        $registry->register('make:controller', fn () => new MakeControllerCommand());
        $registry->register('make:migration', fn () => new MakeMigrationCommand());
        $registry->register('make:entity', fn () => new MakeEntityCommand());
        $registry->register('make:plugin', fn () => new MakePluginCommand());
        $registry->register('plugin:make', fn () => new MakePluginCommand());
        $registry->register('plugin:manage', fn () => new PluginCommand());

        $registry->register('db:schema-inspect', function () {
            $inspector = new SchemaDriftInspector(new Connection(), new EntityMetadataRegistry());
            return new DbSchemaInspectCommand($inspector);
        });

        $registry->register('backup:run', fn () => new BackupCommand());
        $registry->register('schedule:run', fn () => new ScheduleRunCommand());
        $registry->register('schedule:work', fn () => new ScheduleWorkCommand(null, null, $translator));
        $registry->register('layout:export', fn () => new ExportLayoutCommand());
        $registry->register('layout:import', fn () => new ImportLayoutCommand());
        $registry->register('theme:compile', fn () => new CompileThemeCssCommand());
        $registry->register('generate:apidocs', fn () => new GenerateApiDocsCommand());
        $registry->register('outbox:work', fn () => new OutboxWorkCommand(null, $translator));

        $registry->register('db:migrate', function () use ($container, $translator) {
            $conn = self::resolveConnection($container);
            return new DbMigrateCommand(new MigrationRunner($conn), $translator);
        });

        $registry->register('db:rollback', function () use ($container, $translator) {
            $conn = self::resolveConnection($container);
            return new DbRollbackCommand(new MigrationRunner($conn), $translator);
        });

        $registry->register('monitor:check', function () use ($container, $translator) {
            $conn = self::resolveConnection($container);
            return new MonitorCheckCommand(null, $translator, $conn);
        });

        $registry->register('db:import-sqlite', function () use ($container, $translator) {
            $conn = self::resolveConnection($container);
            return new DbImportSqliteCommand($conn, $translator);
        });

        $registry->register('db:transfer', fn () => new DatabaseTransferCommand($translator));
        $registry->register('migrate:dry-run', function () use ($container, $translator) {
            $conn = self::resolveConnection($container);
            return new MigrateDryRunCommand(new MigrationRunner($conn), $translator);
        });

        $registry->register('extension:migrate', function () use ($container, $translator) {
            $conn = self::resolveConnection($container);
            return new ExtensionMigrateCommand($conn, $translator);
        });

        $registry->register('extension:test-profile', function () use ($container, $translator) {
            $conn = self::resolveConnection($container);
            $stateStore = $container->hasBindingOrInstance(\Framework\Contracts\Extension\ExtensionStateRepositoryInterface::class)
                ? $container->get(\Framework\Contracts\Extension\ExtensionStateRepositoryInterface::class)
                : new \Framework\Adapter\State\InMemoryExtensionStateStore();
            return new \App\Console\Commands\ExtensionTestProfileCommand($stateStore, $translator, $conn);
        });

        $registry->register('extension:audit', fn () => new ManifestAuditCommand($translator));
        $registry->register('extension:build-catalog', fn () => new ExtensionCatalogBuildCommand($translator));
        $registry->register('runtime:compile', function () use ($container, $translator) {
            $stateRepo = null;
            if ($container->hasBindingOrInstance(\Framework\Contracts\Extension\ExtensionStateRepositoryInterface::class)) {
                try {
                    $resolved = $container->get(\Framework\Contracts\Extension\ExtensionStateRepositoryInterface::class);
                    if ($resolved instanceof \Framework\Contracts\Extension\ExtensionStateRepositoryInterface) {
                        $stateRepo = $resolved;
                    }
                } catch (\Throwable) {
                    $stateRepo = null;
                }
            }
            $stateRepo ??= new \Framework\Adapter\State\InMemoryExtensionStateStore();
            $sourceFactory = new \App\Adapters\Extension\ExtensionSourceFactory();
            $sources = $sourceFactory->createSources();
            $discoveryService = new \Framework\Engine\ManifestDiscoveryService($sources);
            $compiler = new \Framework\Engine\Compiler\RuntimeCompiler($stateRepo, $discoveryService);
            return new \App\Console\Commands\RuntimeCompileCommand($compiler, $translator);
        });
        $registry->register('runtime:verify', function () use ($translator) {
            $snapshotRepo = new \Framework\Adapter\State\FileExtensionSnapshotRepository();
            return new \App\Console\Commands\RuntimeVerifyCommand($snapshotRepo, $translator);
        });
        $registry->register('seo:audit', fn () => new \App\Console\Commands\SeoAuditCommand($translator));
        $registry->register('architecture:audit', fn () => new \App\Console\Commands\ArchitectureAuditCommand($translator));

        $registry->register('threads:backfill-slugs', function () use ($container) {
            $conn = self::resolveConnection($container);
            return new BackfillThreadSlugsCommand($conn);
        });

        $registry->register('threads:auto-close', fn () => new AutoCloseThreadsCommand(null, $translator));
        $registry->register('content:publish-scheduled', fn () => new PublishScheduledContentCommand(null, $translator));
        $registry->register('cache:clear', fn () => new CacheClearCommand(new Cache(), $translator));
        $registry->register('route:cache', fn () => new RouteCacheCommand($translator));
        $registry->register('route:clear', fn () => new RouteClearCommand($translator));
        $registry->register('routes:export', fn () => new RoutesExportCommand($translator));
        $registry->register('routes:verify', fn () => new RoutesVerifyCommand($translator));
        $registry->register('backup:verify', fn () => new BackupVerifyCommand($translator));
        $registry->register('privacy:export', fn () => new PrivacyExportCommand($translator));
        $registry->register('privacy:purge', fn () => new PrivacyPurgeCommand($translator));
        $registry->register('config:cache', fn () => new ConfigCacheCommand($translator));
        $registry->register('config:clear', fn () => new ConfigClearCommand($translator));
        $registry->register('container:cache', fn () => new ContainerCacheCommand($container, $translator));
        $registry->register('container:clear', fn () => new ContainerClearCommand($translator));
        $registry->register('config:validate', fn () => new ConfigValidateCommand($translator));

        $registry->register('debug:routes', function () use ($container, $translator) {
            $router = $container->has(\App\Http\Router::class) ? $container->get(\App\Http\Router::class) : null;
            return new DebugRoutesCommand($router, $translator);
        });

        $registry->register('debug:container', fn () => new DebugContainerCommand($container, $translator));
        $registry->register('cache:stats', function () use ($container, $translator) {
            $cache = $container->has(\Psr\SimpleCache\CacheInterface::class) ? $container->get(\Psr\SimpleCache\CacheInterface::class) : null;
            return new CacheStatsCommand($cache, $translator);
        });

        $registry->register('db:query-log', fn () => new DbQueryLogCommand(QueryProfiler::getInstance(), $translator));

        $registry->register('health:check', function () use ($container, $translator) {
            $probe = $container->has(\App\Application\Contracts\ReadinessProbeInterface::class) ? $container->get(\App\Application\Contracts\ReadinessProbeInterface::class) : null;
            $cache = $container->has(\Psr\SimpleCache\CacheInterface::class) ? $container->get(\Psr\SimpleCache\CacheInterface::class) : null;
            return new HealthCheckCommand($probe, $cache, $translator);
        });

        $registry->register('make:command', fn () => new MakeCommandCommand($translator));
        $registry->register('make:middleware', fn () => new MakeMiddlewareCommand($translator));

        $registry->register('doctor', function () use ($container, $translator) {
            $probe = $container->has(\App\Application\Contracts\ReadinessProbeInterface::class) ? $container->get(\App\Application\Contracts\ReadinessProbeInterface::class) : null;
            $cache = $container->has(\Psr\SimpleCache\CacheInterface::class) ? $container->get(\Psr\SimpleCache\CacheInterface::class) : null;
            return new DoctorCommand($probe, $cache, $translator);
        });

        $registry->register('dev:watch', fn () => new DevWatchCommand($translator));

        $registry->register('theme:make', fn () => new ThemeMakeCommand($translator));
        $registry->register('theme:validate', function () use ($container, $translator) {
            $themeManager = $container->has(\App\View\ThemeManager::class) ? $container->get(\App\View\ThemeManager::class) : new \App\View\ThemeManager();
            return new ThemeValidateCommand($translator, $themeManager);
        });
        $registry->register('theme:build', fn () => new ThemeBuildCommand($translator));
        $registry->register('theme:activate', function () use ($container, $translator) {
            $themeManager = $container->has(\App\View\ThemeManager::class) ? $container->get(\App\View\ThemeManager::class) : new \App\View\ThemeManager();
            $settings = $container->has(\App\Settings\SettingsSchemaManager::class) ? $container->get(\App\Settings\SettingsSchemaManager::class) : null;
            return new ThemeActivateCommand($translator, $themeManager, $settings);
        });

        $registry->register('queue:work', function () use ($container) {
            $queue = $container->has(QueueInterface::class) ? $container->get(QueueInterface::class) : null;
            return new QueueWorkCommand($queue);
        });

        $registry->register('hosting:cron', function () use ($container) {
            $queue = $container->has(QueueInterface::class) ? $container->get(QueueInterface::class) : null;
            return new HostingCronCommand($queue);
        });

        $registry->register('release:build', fn () => new ReleaseBuildCommand());
        $registry->register('release:validate', fn () => new ReleaseValidateCommand());
        $registry->register('release:version', fn () => new ReleaseVersionCommand());

        $registry->register('queue:retry', function () use ($container) {
            $conn = self::resolveConnection($container);
            $serializer = $container->get(JobSerializerInterface::class);
            return new QueueRetryCommand($conn, $serializer);
        });

        $registry->register('db:seed', function () use ($container, $translator) {
            $conn = self::resolveConnection($container);
            return new SeedCommand($conn, $translator);
        });

        $registry->register('db:seed:benchmark', function () use ($container, $translator) {
            $conn = self::resolveConnection($container);
            return new BenchmarkSeedCommand($conn, $translator);
        });

        $registry->register('search:reindex', function () use ($container) {
            $search = $container->get(SearchManager::class);
            $em = $container->get(EntityManager::class);
            return new SearchReindexCommand($search, $em);
        });

        $registry->register('feed:reindex', function () use ($container, $translator) {
            $em = $container->has(EntityManager::class) ? $container->get(EntityManager::class) : null;
            return new FeedReindexCommand($em, $translator);
        });

        \App\Modules\Migration\Infrastructure\Console\MigrationConsoleRegistrar::register($registry, $container, $translator);
        \App\Console\Registrars\InventoryConsoleRegistrar::register($registry, $container, $translator);
    }

    private static function resolveConnection(Container $container): Connection
    {
        if ($container->has(Connection::class)) {
            return $container->get(Connection::class);
        }
        $allDbConfig = (array)\App\Core\ConfigLoader::loadFile(\App\Core\Path::databaseConfig());
        $default = $allDbConfig['default'] ?? 'mariadb';
        $dbConfig = $allDbConfig['connections'][$default] ?? $allDbConfig['connections']['mariadb'] ?? [];
        return new Connection($dbConfig);
    }
}
