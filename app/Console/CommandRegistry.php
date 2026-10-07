<?php

declare(strict_types=1);

namespace App\Console;

final class CommandRegistry
{
    private array $commands = [];
    private array $lazyCommands = [];

    public function register(string $name, CommandInterface|callable|string $command): void
    {
        if ($command instanceof CommandInterface) {
            $this->commands[$name] = $command;
        } else {
            $this->lazyCommands[$name] = $command;
        }
    }

    public function has(string $name): bool
    {
        return isset($this->commands[$name]) || isset($this->lazyCommands[$name]);
    }

    public function get(string $name, ?CommandResolver $resolver = null): ?CommandInterface
    {
        if (isset($this->commands[$name])) {
            return $this->commands[$name];
        }

        if (isset($this->lazyCommands[$name])) {
            $target = $this->lazyCommands[$name];
            if (is_callable($target)) {
                $cmd = $target();
            } elseif (is_string($target) && $resolver !== null) {
                $cmd = $resolver->resolve($target);
            } elseif (is_string($target) && class_exists($target)) {
                $cmd = new $target();
            } else {
                $cmd = null;
            }

            if ($cmd instanceof CommandInterface) {
                $this->commands[$name] = $cmd;
                unset($this->lazyCommands[$name]);
                return $cmd;
            }
        }

        return null;
    }

    public function all(?CommandResolver $resolver = null): array
    {
        foreach (array_keys($this->lazyCommands) as $name) {
            $this->get($name, $resolver);
        }
        return $this->commands;
    }

    public function getNames(): array
    {
        return array_unique(array_merge(array_keys($this->commands), array_keys($this->lazyCommands)));
    }
}
