<?php

declare(strict_types=1);

namespace App\Events;

class Hook
{
    private static array $actions = [];
    private static array $filters = [];
    private static array $sortedActions = [];
    private static array $sortedFilters = [];

    public static function addAction(string $tag, callable $callback, int $priority = 10, ?string $ownerId = null): void
    {
        self::$actions[$tag][$priority][] = [
            'callback' => $callback,
            'owner' => $ownerId,
        ];
        unset(self::$sortedActions[$tag]);
    }

    public static function doAction(string $tag, mixed ...$args): void
    {
        if (!isset(self::$actions[$tag])) {
            return;
        }

        if (!isset(self::$sortedActions[$tag])) {
            $sorted = self::$actions[$tag];
            ksort($sorted);
            self::$sortedActions[$tag] = $sorted;
        }

        foreach (self::$sortedActions[$tag] as $priorityGroup) {
            foreach ($priorityGroup as $entry) {
                $owner = is_array($entry) && isset($entry['owner']) ? $entry['owner'] : null;
                if ($owner !== null && function_exists('extension_active')) {
                    $container = \App\Core\Container::getInstance();
                    $hasRuntime = $container !== null && (
                        $container->has(\Framework\Contracts\Extension\ExtensionFeatureAvailabilityInterface::class)
                        || $container->has(\Framework\Contracts\Extension\ExtensionRuntimeInterface::class)
                        || $container->has(\Framework\Contracts\Extension\CompiledRuntimeSnapshot::class)
                    );
                    if ($hasRuntime && !extension_active($owner)) {
                        continue;
                    }
                }
                $callback = is_array($entry) && isset($entry['callback']) ? $entry['callback'] : $entry;
                try {
                    call_user_func_array($callback, $args);
                } catch (\Throwable $e) {
                    error_log(sprintf('Hook action error [%s]: %s', $tag, $e->getMessage()));
                }
            }
        }
    }

    public static function addFilter(string $tag, callable $callback, int $priority = 10, ?string $ownerId = null): void
    {
        self::$filters[$tag][$priority][] = [
            'callback' => $callback,
            'owner' => $ownerId,
        ];
        unset(self::$sortedFilters[$tag]);
    }

    public static function applyFilters(string $tag, mixed $value, mixed ...$args): mixed
    {
        if (!isset(self::$filters[$tag])) {
            return $value;
        }

        if (!isset(self::$sortedFilters[$tag])) {
            $sorted = self::$filters[$tag];
            ksort($sorted);
            self::$sortedFilters[$tag] = $sorted;
        }

        foreach (self::$sortedFilters[$tag] as $priorityGroup) {
            foreach ($priorityGroup as $entry) {
                $owner = is_array($entry) && isset($entry['owner']) ? $entry['owner'] : null;
                if ($owner !== null && function_exists('extension_active')) {
                    $container = \App\Core\Container::getInstance();
                    $hasRuntime = $container !== null && (
                        $container->has(\Framework\Contracts\Extension\ExtensionFeatureAvailabilityInterface::class)
                        || $container->has(\Framework\Contracts\Extension\ExtensionRuntimeInterface::class)
                        || $container->has(\Framework\Contracts\Extension\CompiledRuntimeSnapshot::class)
                    );
                    if ($hasRuntime && !extension_active($owner)) {
                        continue;
                    }
                }
                $callback = is_array($entry) && isset($entry['callback']) ? $entry['callback'] : $entry;
                try {
                    $value = call_user_func_array($callback, array_merge([$value], $args));
                } catch (\Throwable $e) {
                    error_log(sprintf('Hook filter error [%s]: %s', $tag, $e->getMessage()));
                }
            }
        }

        return $value;
    }

    public static function removeHooksByOwner(string $ownerId): void
    {
        foreach (self::$actions as $tag => $priorities) {
            foreach ($priorities as $priority => $items) {
                self::$actions[$tag][$priority] = array_values(array_filter(
                    $items,
                    static fn (mixed $item): bool => is_array($item) ? (($item['owner'] ?? null) !== $ownerId) : true
                ));
                if (empty(self::$actions[$tag][$priority])) {
                    unset(self::$actions[$tag][$priority]);
                }
            }
            if (empty(self::$actions[$tag])) {
                unset(self::$actions[$tag]);
            }
        }

        foreach (self::$filters as $tag => $priorities) {
            foreach ($priorities as $priority => $items) {
                self::$filters[$tag][$priority] = array_values(array_filter(
                    $items,
                    static fn (mixed $item): bool => is_array($item) ? (($item['owner'] ?? null) !== $ownerId) : true
                ));
                if (empty(self::$filters[$tag][$priority])) {
                    unset(self::$filters[$tag][$priority]);
                }
            }
            if (empty(self::$filters[$tag])) {
                unset(self::$filters[$tag]);
            }
        }

        self::$sortedActions = [];
        self::$sortedFilters = [];
    }

    public static function clearHooks(): void
    {
        self::$actions = [];
        self::$filters = [];
        self::$sortedActions = [];
        self::$sortedFilters = [];
    }

    public static function clear(): void
    {
        self::clearHooks();
    }
}
