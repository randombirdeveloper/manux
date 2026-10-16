<?php

declare(strict_types=1);

namespace App\Console;

use App\Core\Config;
use App\Core\Container;
use App\I18n\Translator;
use Framework\Contracts\Extension\CommandContribution;
use Throwable;

final class Kernel
{
    private Container $container;
    private Translator $translator;
    private CommandRegistry $registry;
    private CommandResolver $resolver;

    public function __construct(
        Container|Translator|null $container = null,
        ?Translator $translator = null,
        ?CommandRegistry $registry = null,
        ?CommandResolver $resolver = null
    ) {
        if ($container instanceof Translator) {
            $this->translator = $container;
            $this->container = new Container();
        } else {
            $this->container = $container ?? new Container();
            $this->translator = $translator ?? new Translator();
        }

        $this->registry = $registry ?? new CommandRegistry();
        $this->resolver = $resolver ?? new CommandResolver($this->container);

        CoreCommandMap::registerDefaults($this->registry, $this->container, $this->translator);

        if ($this->container->has(\Framework\Contracts\Extension\CompiledRuntimeSnapshot::class)) {
            $snapshot = $this->container->get(\Framework\Contracts\Extension\CompiledRuntimeSnapshot::class);
            if ($snapshot instanceof \Framework\Contracts\Extension\CompiledRuntimeSnapshot) {
                $this->registerExtensionCommands($snapshot->getCommands());
            }
        }
    }

    public function getRegistry(): CommandRegistry
    {
        return $this->registry;
    }

    public function handle(array $argv): int
    {
        try {
            $parsedArgs = [];
            $commandName = null;
            $machineReadable = in_array('--json', array_slice($argv, 1), true);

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

            if (!$machineReadable) {
                $title = $this->translator->trans('cli.title');
                $executedMessage = $this->translator->trans('cli.command_executed', ['command' => $commandName]);
                echo "{$title}\n";
                echo "{$executedMessage}\n\n";
            }

            $cmd = $this->registry->get($commandName, $this->resolver);
            if ($cmd === null) {
                if ($commandName !== 'help') {
                    echo $this->translator->trans('cli.error_line', [
                        'message' => $this->translator->trans('cli.unknown_command', ['command' => $commandName]),
                    ]) . "\n\n";
                }
                $this->renderHelp();
                return $commandName === 'help' ? 0 : 1;
            }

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

    private function registerExtensionCommands(array $commands): void
    {
        foreach ($commands as $key => $entry) {
            if ($entry instanceof CommandContribution) {
                $this->registerExtensionCommand($entry->getName(), $entry->getService());
                continue;
            }
            if (is_array($entry)) {
                $this->registerExtensionCommands($entry);
                continue;
            }
            if (is_string($key) && is_string($entry)) {
                $this->registerExtensionCommand($key, $entry);
            }
        }
    }

    private function registerExtensionCommand(string $name, string $service): void
    {
        if (!$this->registry->has($name)) {
            $this->registry->register($name, fn () => $this->container->make($service));
        }
    }

    private function renderHelp(): void
    {
        echo "==================================================\n";
        echo "   " . $this->translator->trans('cli.help_palette_title') . "\n";
        echo "==================================================\n";
        echo $this->translator->trans('cli.help_palette_usage') . "\n\n";
        echo $this->translator->trans('cli.help_registered_commands') . "\n";

        $allCommands = $this->registry->all($this->resolver);
        foreach ($allCommands as $name => $cmd) {
            if (in_array($name, ['db:schema-sync'])) {
                continue;
            }
            printf("  %-18s %s\n", $cmd->getName(), $cmd->getDescription());
        }
        echo "\n";
    }
}
