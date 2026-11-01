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
                if (!self::isOwnerActive($owner)) {
                    continue;
                }
                $callback = is_array($entry) && isset($entry['callback']) ? $entry['callback'] : $entry;
                \App\Core\Isolation\PluginExecutionSandbox::executeAction($owner, $tag, $callback, $args);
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
                if (!self::isOwnerActive($owner)) {
                    continue;
                }
                $callback = is_array($entry) && isset($entry['callback']) ? $entry['callback'] : $entry;
                $value = \App\Core\Isolation\PluginExecutionSandbox::executeFilter($owner, $tag, $callback, $value, $args);
            }
        }

        return $value;
    }

    public static function removeHooksByOwner(string $ownerId): void
    {
        self::pruneOwnerFromRegistry(self::$actions, $ownerId);
        self::pruneOwnerFromRegistry(self::$filters, $ownerId);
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

    private static function isOwnerActive(?string $owner): bool
    {
        if ($owner === null || !function_exists('extension_active')) {
            return true;
        }

        $container = \App\Core\Container::getInstance();
        $hasRuntime = $container !== null && (
            $container->has(\Framework\Contracts\Extension\ExtensionFeatureAvailabilityInterface::class)
            || $container->has(\Framework\Contracts\Extension\ExtensionRuntimeInterface::class)
            || $container->has(\Framework\Contracts\Extension\CompiledRuntimeSnapshot::class)
        );

        return !$hasRuntime || extension_active($owner);
    }

    private static function pruneOwnerFromRegistry(array &$registry, string $ownerId): void
    {
        foreach ($registry as $tag => $priorities) {
            foreach ($priorities as $priority => $items) {
                $registry[$tag][$priority] = array_values(array_filter(
                    $items,
                    static fn (mixed $item): bool => is_array($item) ? (($item['owner'] ?? null) !== $ownerId) : true
                ));
                if (empty($registry[$tag][$priority])) {
                    unset($registry[$tag][$priority]);
                }
            }
            if (empty($registry[$tag])) {
                unset($registry[$tag]);
            }
        }
    }
}
