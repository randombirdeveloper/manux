<?php

declare(strict_types=1);

namespace App\Events;

class HookBus implements HookBusInterface
{
    private array $actions = [];
    private array $filters = [];

    public function addAction(string $tag, callable $callback, int $priority = 10): void
    {
        $this->actions[$tag][$priority][] = $callback;
    }

    public function doAction(string $tag, mixed ...$args): void
    {
        if (!isset($this->actions[$tag])) {
            return;
        }

        ksort($this->actions[$tag]);

        foreach ($this->actions[$tag] as $priorityGroup) {
            foreach ($priorityGroup as $callback) {
                call_user_func_array($callback, $args);
            }
        }
    }

    public function addFilter(string $tag, callable $callback, int $priority = 10): void
    {
        $this->filters[$tag][$priority][] = $callback;
    }

    public function applyFilters(string $tag, mixed $value, mixed ...$args): mixed
    {
        if (!isset($this->filters[$tag])) {
            return $value;
        }

        ksort($this->filters[$tag]);

        foreach ($this->filters[$tag] as $priorityGroup) {
            foreach ($priorityGroup as $callback) {
                $value = call_user_func_array($callback, array_merge([$value], $args));
            }
        }

        return $value;
    }

    public function clearHooks(): void
    {
        $this->actions = [];
        $this->filters = [];
    }
}
