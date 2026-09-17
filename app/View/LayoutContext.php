<?php

declare(strict_types=1);

namespace App\View;

final class LayoutContext
{
    private static array $contentStack = [];
    private static array $sections = [];
    private static array $sectionStack = [];

    public static function push(string $content): void
    {
        self::$contentStack[] = $content;
    }

    public static function pop(): ?string
    {
        return array_pop(self::$contentStack);
    }

    public static function get(?string $default = ''): string
    {
        if (!empty(self::$contentStack)) {
            return self::$contentStack[count(self::$contentStack) - 1];
        }

        if (isset($GLOBALS['content']) && is_string($GLOBALS['content'])) {
            return $GLOBALS['content'];
        }

        return $default ?? '';
    }

    public static function has(): bool
    {
        return !empty(self::$contentStack) && self::$contentStack[count(self::$contentStack) - 1] !== '';
    }

    public static function set(string $content): void
    {
        if (empty(self::$contentStack)) {
            self::$contentStack[] = $content;
        } else {
            self::$contentStack[count(self::$contentStack) - 1] = $content;
        }
    }

    public static function startSection(string $name): void
    {
        self::$sectionStack[] = $name;
        ob_start();
    }

    public static function endSection(): void
    {
        if (empty(self::$sectionStack)) {
            return;
        }

        $name = array_pop(self::$sectionStack);
        self::$sections[$name] = (string) ob_get_clean();
    }

    public static function getSection(string $name, ?string $default = ''): string
    {
        return self::$sections[$name] ?? ($default ?? '');
    }

    public static function hasSection(string $name): bool
    {
        return !empty(self::$sections[$name]);
    }

    public static function clear(): void
    {
        self::$contentStack = [];
        self::$sections = [];
        self::$sectionStack = [];
    }
}
