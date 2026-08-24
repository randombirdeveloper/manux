<?php

declare(strict_types=1);

namespace App\View;

class WidgetRegion
{
    private static array $regions = [];

    public static function registerWidget(string $region, callable $widget): void
    {
        self::$regions[$region][] = $widget;
    }

    public static function renderRegion(string $region, array $params = []): string
    {
        if (!isset(self::$regions[$region])) {
            return '';
        }

        $html = '';
        foreach (self::$regions[$region] as $widget) {
            $html .= call_user_func($widget, $params);
        }

        return $html;
    }

    public static function clear(): void
    {
        self::$regions = [];
    }
}

