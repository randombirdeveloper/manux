<?php

declare(strict_types=1);

namespace App\Events;

class HookBus implements HookBusInterface
{
    private array $actions = [];
    private array $filters = [];
    private array $sortedActions = [];
    private array $sortedFilters = [];

    public function addAction(string $tag, callable $callback, int $priority = 10, ?string $ownerId = null): void
    {
        $this->actions[$tag][$priority][] = [
            'callback' => $callback,
            'owner' => $ownerId,
        ];
        unset($this->sortedActions[$tag]);
    }

    public function doAction(string $tag, mixed ...$args): void
    {
        if (!isset($this->actions[$tag])) {
            return;
        }

        if (!isset($this->sortedActions[$tag])) {
            $sorted = $this->actions[$tag];
            ksort($sorted);
            $this->sortedActions[$tag] = $sorted;
        }

        foreach ($this->sortedActions[$tag] as $priorityGroup) {
            foreach ($priorityGroup as $entry) {
                $callback = is_array($entry) && isset($entry['callback']) ? $entry['callback'] : $entry;
                call_user_func_array($callback, $args);
            }
        }
    }

    public function addFilter(string $tag, callable $callback, int $priority = 10, ?string $ownerId = null): void
    {
        $this->filters[$tag][$priority][] = [
            'callback' => $callback,
            'owner' => $ownerId,
        ];
        unset($this->sortedFilters[$tag]);
    }

    public function applyFilters(string $tag, mixed $value, mixed ...$args): mixed
    {
        if (!isset($this->filters[$tag])) {
            return $value;
        }

        if (!isset($this->sortedFilters[$tag])) {
            $sorted = $this->filters[$tag];
            ksort($sorted);
            $this->sortedFilters[$tag] = $sorted;
        }

        foreach ($this->sortedFilters[$tag] as $priorityGroup) {
            foreach ($priorityGroup as $entry) {
                $callback = is_array($entry) && isset($entry['callback']) ? $entry['callback'] : $entry;
                $value = call_user_func_array($callback, array_merge([$value], $args));
            }
        }

        return $value;
    }

    public function removeHooksByOwner(string $ownerId): void
    {
        foreach ($this->actions as $tag => $priorities) {
            foreach ($priorities as $priority => $items) {
                $this->actions[$tag][$priority] = array_values(array_filter(
                    $items,
                    static fn (mixed $item): bool => is_array($item) ? (($item['owner'] ?? null) !== $ownerId) : true
                ));
                if (empty($this->actions[$tag][$priority])) {
                    unset($this->actions[$tag][$priority]);
                }
            }
            if (empty($this->actions[$tag])) {
                unset($this->actions[$tag]);
            }
        }

        foreach ($this->filters as $tag => $priorities) {
            foreach ($priorities as $priority => $items) {
                $this->filters[$tag][$priority] = array_values(array_filter(
                    $items,
                    static fn (mixed $item): bool => is_array($item) ? (($item['owner'] ?? null) !== $ownerId) : true
                ));
                if (empty($this->filters[$tag][$priority])) {
                    unset($this->filters[$tag][$priority]);
                }
            }
            if (empty($this->filters[$tag])) {
                unset($this->filters[$tag]);
            }
        }

        $this->sortedActions = [];
        $this->sortedFilters = [];
    }

    public function clearHooks(): void
    {
        $this->actions = [];
        $this->filters = [];
        $this->sortedActions = [];
        $this->sortedFilters = [];
    }
}
