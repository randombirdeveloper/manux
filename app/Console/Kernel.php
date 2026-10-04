<?php

declare(strict_types=1);

namespace App\Console;

use App\Console\Commands\BackupCommand;
use App\Console\Commands\CacheClearCommand;
use App\Console\Commands\SeedCommand;
use App\Console\Commands\CompileThemeCssCommand;
use App\Console\Commands\DbSchemaInspectCommand;
use App\Console\Commands\DbMigrateCommand;
use App\Console\Commands\DbRollbackCommand;
use App\Console\Commands\ExportLayoutCommand;
use App\Console\Commands\GenerateApiDocsCommand;
use App\Console\Commands\ImportLayoutCommand;
use App\Console\Commands\MakeControllerCommand;
use App\Console\Commands\MakeEntityCommand;
use App\Console\Commands\MakeMigrationCommand;
use App\Console\Commands\MakeCommandCommand;
use App\Console\Commands\MakeMiddlewareCommand;
use App\Console\Commands\DoctorCommand;
use App\Console\Commands\DevWatchCommand;
use App\Console\Commands\MakePluginCommand;
use App\Console\Commands\MonitorCheckCommand;
use App\Console\Commands\PluginCommand;
use App\Console\Commands\OutboxWorkCommand;
use App\Console\Commands\QueueRetryCommand;
use App\Console\Commands\QueueWorkCommand;
use App\Console\Commands\RouteCacheCommand;
use App\Console\Commands\RouteClearCommand;
use App\Console\Commands\DatabaseTransferCommand;
use App\Console\Commands\RoutesExportCommand;
use App\Console\Commands\RoutesVerifyCommand;
use App\Console\Commands\ConfigCacheCommand;
use App\Console\Commands\ConfigClearCommand;
use App\Console\Commands\ContainerCacheCommand;
use App\Console\Commands\ContainerClearCommand;
use App\Console\Commands\ScheduleRunCommand;
use App\Console\Commands\ScheduleWorkCommand;
use App\Console\Commands\SearchReindexCommand;
use App\Console\Commands\BackfillThreadSlugsCommand;
use App\Console\Commands\AutoCloseThreadsCommand;
use App\Console\Commands\HostingCronCommand;
use App\Console\Commands\PublishScheduledContentCommand;
use App\Core\Config;
use App\Cache\Cache;
use App\Core\Container;
use App\Database\Connection;
use App\Database\EntityManager;
use App\Database\MigrationRunner;
use App\I18n\Translator;
use App\Infrastructure\Persistence\Metadata\EntityMetadataRegistry;
use App\Infrastructure\Persistence\SchemaDriftInspector;
use App\Queue\QueueInterface;
use App\Queue\JobSerializerInterface;
use App\Search\SearchManager;
use Throwable;

class Kernel
{
    private Container $container;
    private Translator $translator;
    private array $commands = [];

    public function __construct(Container|Translator|null $container = null, ?Translator $translator = null)
    {
        if ($container instanceof Translator) {
            $this->translator = $container;
            $this->container = new Container();
        } else {
            $this->container = $container ?? new Container();
            $this->translator = $translator ?? new Translator();
        }

        $this->registerCommands();
    }

    private function registerCommands(): void
    {
        $this->commands['make:controller'] = new MakeControllerCommand();
        $this->commands['make:migration'] = new MakeMigrationCommand();
        $this->commands['make:entity'] = new MakeEntityCommand();
        $this->commands['make:plugin'] = new MakePluginCommand();
        $this->commands['plugin:manage'] = new PluginCommand();
        $schemaInspector = new SchemaDriftInspector(new Connection(), new EntityMetadataRegistry());
        $this->commands['db:schema-inspect'] = new DbSchemaInspectCommand($schemaInspector);
        $this->commands['backup:run'] = new BackupCommand();
        $this->commands['schedule:run'] = new ScheduleRunCommand();
        $this->commands['schedule:work'] = new ScheduleWorkCommand(null, null, $this->translator);
        $this->commands['layout:export'] = new ExportLayoutCommand();
        $this->commands['layout:import'] = new ImportLayoutCommand();
        $this->commands['theme:compile'] = new CompileThemeCssCommand();
        $this->commands['generate:apidocs'] = new GenerateApiDocsCommand();
        $this->commands['outbox:work'] = new OutboxWorkCommand(null, $this->translator);

        $databaseConnection = $this->container->has(Connection::class)
            ? $this->container->get(Connection::class)
            : new Connection();
        $this->commands['db:migrate'] = new DbMigrateCommand(new MigrationRunner($databaseConnection), $this->translator);
        $this->commands['db:rollback'] = new DbRollbackCommand(new MigrationRunner($databaseConnection), $this->translator);
        $this->commands['monitor:check'] = new MonitorCheckCommand(null, $this->translator, $databaseConnection);
        $this->commands['db:import-sqlite'] = new \App\Console\Commands\DbImportSqliteCommand($databaseConnection, $this->translator);
        $this->commands['db:transfer'] = new DatabaseTransferCommand($this->translator);
        $this->commands['migrate:dry-run'] = new \App\Console\Commands\MigrateDryRunCommand(new MigrationRunner($databaseConnection), $this->translator);
        $this->commands['extension:migrate'] = new \App\Console\Commands\ExtensionMigrateCommand($databaseConnection, $this->translator);
        $this->commands['extension:audit'] = new \App\Console\Commands\ManifestAuditCommand($this->translator);
        $this->commands['extension:build-catalog'] = new \App\Console\Commands\ExtensionCatalogBuildCommand($this->translator);
        $this->commands['migrate:v2'] = new \App\Console\Commands\MigrateToV2Command($databaseConnection, $this->translator);
        $this->commands['threads:backfill-slugs'] = new BackfillThreadSlugsCommand($databaseConnection);
        $this->commands['threads:auto-close'] = new AutoCloseThreadsCommand(null, $this->translator);
        $this->commands['content:publish-scheduled'] = new PublishScheduledContentCommand(null, $this->translator);
        $this->commands['cache:clear'] = new CacheClearCommand(new Cache(), $this->translator);
        $this->commands['route:cache'] = new RouteCacheCommand($this->translator);
        $this->commands['route:clear'] = new RouteClearCommand($this->translator);
        $this->commands['routes:export'] = new RoutesExportCommand($this->translator);
        $this->commands['routes:verify'] = new RoutesVerifyCommand($this->translator);
        $this->commands['backup:verify'] = new \App\Console\Commands\BackupVerifyCommand($this->translator);
        $this->commands['privacy:export'] = new \App\Console\Commands\PrivacyExportCommand($this->translator);
        $this->commands['privacy:purge'] = new \App\Console\Commands\PrivacyPurgeCommand($this->translator);
        $this->commands['config:cache'] = new ConfigCacheCommand($this->translator);
        $this->commands['config:clear'] = new ConfigClearCommand($this->translator);
        $this->commands['container:cache'] = new ContainerCacheCommand($this->container, $this->translator);
        $this->commands['container:clear'] = new ContainerClearCommand($this->translator);
        $this->commands['config:validate'] = new \App\Console\Commands\ConfigValidateCommand($this->translator);
        $this->commands['debug:routes'] = new \App\Console\Commands\DebugRoutesCommand($this->container->has(\App\Http\Router::class) ? $this->container->get(\App\Http\Router::class) : null, $this->translator);
        $this->commands['debug:container'] = new \App\Console\Commands\DebugContainerCommand($this->container, $this->translator);
        $this->commands['cache:stats'] = new \App\Console\Commands\CacheStatsCommand($this->container->has(\Psr\SimpleCache\CacheInterface::class) ? $this->container->get(\Psr\SimpleCache\CacheInterface::class) : null, $this->translator);
        $this->commands['db:query-log'] = new \App\Console\Commands\DbQueryLogCommand(\App\Database\QueryProfiler::getInstance(), $this->translator);
        $this->commands['health:check'] = new \App\Console\Commands\HealthCheckCommand($this->container->has(\App\Application\Contracts\ReadinessProbeInterface::class) ? $this->container->get(\App\Application\Contracts\ReadinessProbeInterface::class) : null, $this->container->has(\Psr\SimpleCache\CacheInterface::class) ? $this->container->get(\Psr\SimpleCache\CacheInterface::class) : null, $this->translator);
        $this->commands['make:command'] = new MakeCommandCommand($this->translator);
        $this->commands['make:middleware'] = new MakeMiddlewareCommand($this->translator);
        $this->commands['doctor'] = new DoctorCommand(
            $this->container->has(\App\Application\Contracts\ReadinessProbeInterface::class) ? $this->container->get(\App\Application\Contracts\ReadinessProbeInterface::class) : null,
            $this->container->has(\Psr\SimpleCache\CacheInterface::class) ? $this->container->get(\Psr\SimpleCache\CacheInterface::class) : null,
            $this->translator
        );
        $this->commands['dev:watch'] = new DevWatchCommand($this->translator);
        $themeManager = $this->container->has(\App\View\ThemeManager::class) ? $this->container->get(\App\View\ThemeManager::class) : new \App\View\ThemeManager();
        $this->commands['theme:make'] = new \App\Console\Commands\Theme\ThemeMakeCommand($this->translator);
        $this->commands['theme:validate'] = new \App\Console\Commands\Theme\ThemeValidateCommand($this->translator, $themeManager);
        $this->commands['theme:build'] = new \App\Console\Commands\Theme\ThemeBuildCommand($this->translator);
        $this->commands['theme:activate'] = new \App\Console\Commands\Theme\ThemeActivateCommand($this->translator, $themeManager, $this->container->has(\App\Settings\SettingsSchemaManager::class) ? $this->container->get(\App\Settings\SettingsSchemaManager::class) : null);

        $queueInstance = $this->container->has(QueueInterface::class) ? $this->container->get(QueueInterface::class) : null;
        if ($queueInstance !== null) {
            $this->commands['queue:work'] = new QueueWorkCommand($queueInstance);
        }
        $this->commands['hosting:cron'] = new HostingCronCommand($queueInstance);
        $this->commands['release:build'] = new \App\Console\Commands\ReleaseBuildCommand();

        if ($this->container->has(Connection::class) && $this->container->has(JobSerializerInterface::class)) {
            $conn = $this->container->get(Connection::class);
            $this->commands['queue:retry'] = new QueueRetryCommand($conn, $this->container->get(JobSerializerInterface::class));
            $this->commands['db:seed'] = new SeedCommand($conn, $this->translator);
            $this->commands['db:seed:benchmark'] = new \App\Console\Commands\BenchmarkSeedCommand($conn, $this->translator);
        } else {
            $allDbConfig = (array)\App\Core\ConfigLoader::loadFile(\App\Core\Path::databaseConfig());
            $default = $allDbConfig['default'] ?? 'mariadb';
            $dbConfig = $allDbConfig['connections'][$default] ?? $allDbConfig['connections']['mariadb'] ?? [];
            $conn = new Connection($dbConfig);
            $this->commands['db:seed'] = new SeedCommand($conn, $this->translator);
            $this->commands['db:seed:benchmark'] = new \App\Console\Commands\BenchmarkSeedCommand($conn, $this->translator);
        }

        if ($this->container->has(SearchManager::class) && $this->container->has(EntityManager::class)) {
            $search = $this->container->get(SearchManager::class);
            $em = $this->container->get(EntityManager::class);
            $this->commands['search:reindex'] = new SearchReindexCommand($search, $em);
        }

        $feedEm = $this->container->has(EntityManager::class) ? $this->container->get(EntityManager::class) : null;
        $this->commands['feed:reindex'] = new \App\Console\Commands\FeedReindexCommand($feedEm, $this->translator);
    }

    public function handle(array $argv): int
    {
        try {
            $parsedArgs = [];
            $commandName = null;

            foreach (array_slice($argv, 1) as $arg) {
                if (str_starts_with($arg, '--lang=')) {
                    $lang = substr($arg, 7);
                    $this->translator->setLocale($lang);
                } elseif ($commandName === null && !str_starts_with($arg, '--')) {
                    $commandName = $arg;
                } else {
                    $parsedArgs[] = $arg;
                }
            }

            $commandName = $commandName ?? 'help';

            $title = $this->translator->trans('cli.title');
            $executedMessage = $this->translator->trans('cli.command_executed', ['command' => $commandName]);

            echo "{$title}\n";
            echo "{$executedMessage}\n\n";

            if (!isset($this->commands[$commandName])) {
                if ($commandName !== 'help') {
                    echo $this->translator->trans('cli.error_line', [
                        'message' => $this->translator->trans('cli.unknown_command', ['command' => $commandName]),
                    ]) . "\n\n";
                }
                $this->renderHelp();
                return $commandName === 'help' ? 0 : 1;
            }

            $cmd = $this->commands[$commandName];
            return $cmd->execute($parsedArgs);
        } catch (Throwable $e) {
            echo "\n" . $this->translator->trans('cli.error_line', [
                'message' => $this->translator->trans('cli.command_failed', ['error' => $e->getMessage()]),
            ]) . "\n";
            if (Config::get('app.debug', false)) {
                echo $this->translator->trans('cli.debug_file', ['file' => $e->getFile(), 'line' => $e->getLine()]) . "\n";
                echo $this->translator->trans('cli.debug_stack', ['stack' => $e->getTraceAsString()]) . "\n";
            }
            return 1;
        }
    }

    private function renderHelp(): void
    {
        echo "==================================================\n";
        echo "   " . $this->translator->trans('cli.help_palette_title') . "\n";
        echo "==================================================\n";
        echo $this->translator->trans('cli.help_palette_usage') . "\n\n";
        echo $this->translator->trans('cli.help_registered_commands') . "\n";

        foreach ($this->commands as $name => $cmd) {
            if (in_array($name, ['db:schema-sync'])) {
                continue;
            }
            printf("  %-18s %s\n", $cmd->getName(), $cmd->getDescription());
        }
        echo "\n";
    }
}
