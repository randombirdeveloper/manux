<?php

declare(strict_types=1);

namespace App\View;

use App\Security\XssFilter;

class ShortcodeEngine
{
    private static array $shortcodes = [];

    public static function register(string $name, callable $callback): void
    {
        self::$shortcodes[$name] = $callback;
    }

    public static function parse(string $content): string
    {
        if (empty(self::$shortcodes) || !str_contains($content, '[[')) {
            return $content;
        }

        return (string)preg_replace_callback('/\[\[([a-zA-Z0-9_:.-]+)(?:\s+([^\]]+))?\]\]/', function ($matches) {
            $name = $matches[1];
            $attrStr = $matches[2] ?? '';

            if (!isset(self::$shortcodes[$name])) {
                return $matches[0];
            }

            $params = self::parseAttributes($attrStr);
            $result = \App\Core\Isolation\PluginExecutionSandbox::executeShortcode($name, self::$shortcodes[$name], $params);

            return XssFilter::sanitize($result);
        }, $content);
    }

    private static function parseAttributes(string $attrStr): array
    {
        $params = [];
        if (preg_match_all('/([a-zA-Z0-9_-]+)="([^"]*)"/', $attrStr, $matches, PREG_SET_ORDER)) {
            foreach ($matches as $match) {
                $params[$match[1]] = $match[2];
            }
        }
        return $params;
    }

    public static function clear(): void
    {
        self::$shortcodes = [];
    }
}
