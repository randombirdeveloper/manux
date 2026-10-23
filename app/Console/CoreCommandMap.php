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
use App\Console\Commands\ManifestAuditCommand;
use App\Console\Commands\MigrateDryRunCommand;
use App\Console\Commands\MigrateToV2Command;
use App\Console\Commands\MonitorCheckCommand;
use App\Console\Commands\OutboxWorkCommand;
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
use App\Console\Commands\Theme\ThemeBuildCommand;
use App\Console\Commands\Theme\ThemeContractsCommand;
use App\Console\Commands\Theme\ThemeDevCommand;
use App\Console\Commands\Theme\ThemeMakeCommand;
use App\Console\Commands\Theme\ThemePackageCommand;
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
        $registry->register('extension:make', fn () => new \App\Console\Commands\Extension\ExtensionMakeCommand());
        $registry->register('extension:validate', fn () => new \App\Console\Commands\Extension\ExtensionValidateCommand());
        $registry->register('extension:doctor', fn () => new \App\Console\Commands\Extension\ExtensionDoctorCommand());
        $registry->register('extension:points', fn () => new \App\Console\Commands\Extension\ExtensionPointsCommand());
        $registry->register('extension:list', fn () => new \App\Console\Commands\Extension\ExtensionListCommand());
        $registry->register('extension:info', fn () => new \App\Console\Commands\Extension\ExtensionInfoCommand());
        $registry->register('extension:enable', fn () => new \App\Console\Commands\Extension\ExtensionToggleCommand(\App\Console\Commands\Extension\ExtensionToggleCommand::ACTION_ENABLE));
        $registry->register('extension:disable', fn () => new \App\Console\Commands\Extension\ExtensionToggleCommand(\App\Console\Commands\Extension\ExtensionToggleCommand::ACTION_DISABLE));
        $registry->register('extension:theme-select', fn () => new \App\Console\Commands\Extension\ExtensionThemeSelectCommand());
        $registry->register('extension:package', fn () => new \App\Console\Commands\Extension\ExtensionPackageCommand());
        $registry->register('extension:sign', fn () => new \App\Console\Commands\Extension\ExtensionSignCommand());
        $registry->register('extension:install', fn () => new \App\Console\Commands\Extension\ExtensionInstallCommand());
        $registry->register('extension:update', fn () => new \App\Console\Commands\Extension\ExtensionUpdateCommand());
        $registry->register('extension:uninstall', fn () => new \App\Console\Commands\Extension\ExtensionUninstallCommand());

        $registry->register('db:schema-inspect', function () {
            $inspector = new SchemaDriftInspector(new Connection(), new EntityMetadataRegistry());
            return new DbSchemaInspectCommand($inspector);
        });

        $registry->register('db:schema-snapshot', function () {
            $registryMeta = new EntityMetadataRegistry();
            $inspector = new SchemaDriftInspector(new Connection(), $registryMeta);
            return new \App\Console\Commands\DbSchemaSnapshotCommand($registryMeta, $inspector);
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
        $registry->register('extension:cache:warm', fn () => new \App\Console\Commands\WarmExtensionCacheCommand($translator));
        $registry->register('extension:cache:clear', fn () => new \App\Console\Commands\ClearExtensionCacheCommand($translator));
        $registry->register('extension:state-import', function () use ($container) {
            $stateRepo = $container->hasBindingOrInstance(\Framework\Contracts\Extension\ExtensionStateRepositoryInterface::class)
                ? $container->get(\Framework\Contracts\Extension\ExtensionStateRepositoryInterface::class)
                : new \Framework\Adapter\State\InMemoryExtensionStateStore();
            if (!$stateRepo instanceof \Framework\Contracts\Extension\ExtensionStateRepositoryInterface) {
                $stateRepo = new \Framework\Adapter\State\InMemoryExtensionStateStore();
            }
            $sources = (new \App\Adapters\Extension\ExtensionSourceFactory())->createSources();
            return new \App\Console\Commands\ExtensionStateImportCommand($stateRepo, new \Framework\Engine\ManifestDiscoveryService($sources));
        });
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
            $sources = (new \App\Adapters\Extension\ExtensionSourceFactory())->createSources();
            $compiler = new \Framework\Engine\Compiler\RuntimeCompiler($stateRepo, new \Framework\Engine\ManifestDiscoveryService($sources));
            return new \App\Console\Commands\RuntimeCompileCommand($compiler, $translator);
        });
        $registry->register('runtime:verify', fn () => new \App\Console\Commands\RuntimeVerifyCommand(new \Framework\Adapter\State\FileExtensionSnapshotRepository(), $translator));
        $registry->register('seo:audit', fn () => new \App\Console\Commands\SeoAuditCommand($translator));
        $registry->register('architecture:audit', fn () => new \App\Console\Commands\ArchitectureAuditCommand($translator));
        $registry->register('threads:backfill-slugs', fn () => new BackfillThreadSlugsCommand(self::resolveConnection($container)));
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
        $registry->register('debug:routes', fn () => new DebugRoutesCommand($container->has(\App\Http\Router::class) ? $container->get(\App\Http\Router::class) : null, $translator));
        $registry->register('debug:container', fn () => new DebugContainerCommand($container, $translator));
        $registry->register('cache:stats', fn () => new CacheStatsCommand($container->has(\Psr\SimpleCache\CacheInterface::class) ? $container->get(\Psr\SimpleCache\CacheInterface::class) : null, $translator));
        $registry->register('db:query-log', fn () => new DbQueryLogCommand(QueryProfiler::getInstance(), $translator));
        $registry->register('health:check', fn () => new HealthCheckCommand(
            $container->has(\App\Application\Contracts\ReadinessProbeInterface::class) ? $container->get(\App\Application\Contracts\ReadinessProbeInterface::class) : null,
            $container->has(\Psr\SimpleCache\CacheInterface::class) ? $container->get(\Psr\SimpleCache\CacheInterface::class) : null,
            $translator
        ));
        $registry->register('make:command', fn () => new MakeCommandCommand($translator));
        $registry->register('make:middleware', fn () => new MakeMiddlewareCommand($translator));
        $registry->register('doctor', fn () => new DoctorCommand(
            $container->has(\App\Application\Contracts\ReadinessProbeInterface::class) ? $container->get(\App\Application\Contracts\ReadinessProbeInterface::class) : null,
            $container->has(\Psr\SimpleCache\CacheInterface::class) ? $container->get(\Psr\SimpleCache\CacheInterface::class) : null,
            $translator
        ));
        $registry->register('dev:watch', fn () => new DevWatchCommand($translator));
        $registry->register('theme:build', fn () => new ThemeBuildCommand($translator));
        $registry->register('theme:contracts', fn () => new ThemeContractsCommand($translator));
        $registry->register('theme:dev', fn () => new ThemeDevCommand($translator));
        $registry->register('theme:make', fn () => new ThemeMakeCommand($translator));
        $registry->register('theme:validate', fn () => new ThemeValidateCommand($translator));
        $registry->register('theme:package', fn () => new ThemePackageCommand($translator));
        $registry->register('queue:work', fn () => new QueueWorkCommand($container->has(QueueInterface::class) ? $container->get(QueueInterface::class) : null));
        $registry->register('hosting:cron', fn () => new HostingCronCommand($container->has(QueueInterface::class) ? $container->get(QueueInterface::class) : null));
        $registry->register('release:build', fn () => new ReleaseBuildCommand());
        $registry->register('release:validate', fn () => new ReleaseValidateCommand());
        $registry->register('release:version', fn () => new ReleaseVersionCommand());
        $registry->register('queue:retry', fn () => new QueueRetryCommand(self::resolveConnection($container), $container->get(JobSerializerInterface::class)));
        $registry->register('db:seed', fn () => new SeedCommand(self::resolveConnection($container), $translator));
        $registry->register('db:seed:benchmark', fn () => new BenchmarkSeedCommand(self::resolveConnection($container), $translator));
        $registry->register('search:reindex', fn () => new SearchReindexCommand($container->get(SearchManager::class), $container->get(EntityManager::class)));
        $registry->register('feed:reindex', fn () => new FeedReindexCommand($container->has(EntityManager::class) ? $container->get(EntityManager::class) : null, $translator));
        $registry->register('feed:reconcile', fn () => new \App\Console\Commands\ReconcileFeedIndexCommand($container->has(EntityManager::class) ? $container->get(EntityManager::class) : null, $translator));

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
