<?php

declare(strict_types=1);

namespace App\Events;

class Hook
{
    private static array $actions = [];
    private static array $filters = [];

    public static function addAction(string $tag, callable $callback, int $priority = 10): void
    {
        self::$actions[$tag][$priority][] = $callback;
    }

    public static function doAction(string $tag, mixed ...$args): void
    {
        if (!isset(self::$actions[$tag])) {
            return;
        }

        ksort(self::$actions[$tag]);

        foreach (self::$actions[$tag] as $priorityGroup) {
            foreach ($priorityGroup as $callback) {
                call_user_func_array($callback, $args);
            }
        }
    }

    public static function addFilter(string $tag, callable $callback, int $priority = 10): void
    {
        self::$filters[$tag][$priority][] = $callback;
    }

    public static function applyFilters(string $tag, mixed $value, mixed ...$args): mixed
    {
        if (!isset(self::$filters[$tag])) {
            return $value;
        }

        ksort(self::$filters[$tag]);

        foreach (self::$filters[$tag] as $priorityGroup) {
            foreach ($priorityGroup as $callback) {
                $value = call_user_func_array($callback, array_merge([$value], $args));
            }
        }

        return $value;
    }

    public static function clearHooks(): void
    {
        self::$actions = [];
        self::$filters = [];
    }
}

