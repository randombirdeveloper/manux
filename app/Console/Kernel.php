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
use App\Console\Commands\MakePluginCommand;
use App\Console\Commands\PluginCommand;
use App\Console\Commands\QueueRetryCommand;
use App\Console\Commands\QueueWorkCommand;
use App\Console\Commands\SearchReindexCommand;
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
        $this->commands['layout:export'] = new ExportLayoutCommand();
        $this->commands['layout:import'] = new ImportLayoutCommand();
        $this->commands['theme:compile'] = new CompileThemeCssCommand();
        $this->commands['generate:apidocs'] = new GenerateApiDocsCommand();

        $databaseConnection = $this->container->has(Connection::class)
            ? $this->container->get(Connection::class)
            : new Connection();
        $this->commands['db:migrate'] = new DbMigrateCommand(new MigrationRunner($databaseConnection), $this->translator);
        $this->commands['db:rollback'] = new DbRollbackCommand(new MigrationRunner($databaseConnection), $this->translator);
        $this->commands['cache:clear'] = new CacheClearCommand(new Cache(), $this->translator);

        if ($this->container->has(QueueInterface::class)) {
            $queue = $this->container->get(QueueInterface::class);
            $this->commands['queue:work'] = new QueueWorkCommand($queue);
        }

        if ($this->container->has(Connection::class) && $this->container->has(JobSerializerInterface::class)) {
            $conn = $this->container->get(Connection::class);
            $this->commands['queue:retry'] = new QueueRetryCommand($conn, $this->container->get(JobSerializerInterface::class));
            $this->commands['db:seed'] = new SeedCommand($conn, $this->translator);
        } else {
            
            $dbConfig = [];
            $configPath = __DIR__ . '/../../config/database.php';
            if (file_exists($configPath)) {
                $allDbConfig = require $configPath;
                $default = $allDbConfig['default'] ?? 'mariadb';
                $dbConfig = $allDbConfig['connections'][$default] ?? $allDbConfig['connections']['mariadb'] ?? [];
            }
            $conn = new Connection($dbConfig);
            $this->commands['db:seed'] = new SeedCommand($conn, $this->translator);
        }

        if ($this->container->has(SearchManager::class) && $this->container->has(EntityManager::class)) {
            $search = $this->container->get(SearchManager::class);
            $em = $this->container->get(EntityManager::class);
            $this->commands['search:reindex'] = new SearchReindexCommand($search, $em);
        }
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
