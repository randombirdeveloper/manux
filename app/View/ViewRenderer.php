<?php

declare(strict_types=1);

namespace App\View;

final class ViewRenderer
{
    private static array $pathCache = [];

    public static function resolve(string $filePath): string
    {
        return self::$pathCache[$filePath] ??= \App\Core\FileLoader::path($filePath);
    }

    public static function clearCache(): void
    {
        self::$pathCache = [];
    }

    public static function capture(string $filePath, array $data = []): string
    {
        $resolvedPath = self::resolve($filePath);
        if (!file_exists($resolvedPath)) {
            return '';
        }

        $pushed = false;
        if (array_key_exists('content', $data) && is_string($data['content'])) {
            LayoutContext::push($data['content']);
            $pushed = true;
        }

        ob_start();
        try {
            (static function (string $__path, array $__data): void {
                extract($__data, EXTR_SKIP);
                require $__path;
            })($resolvedPath, $data);
        } finally {
            if ($pushed) {
                LayoutContext::pop();
            }
        }

        return (string) ob_get_clean();
    }

    public static function include(string $filePath, array $data = []): void
    {
        $resolvedPath = self::resolve($filePath);
        if (!file_exists($resolvedPath)) {
            return;
        }

        $pushed = false;
        if (array_key_exists('content', $data) && is_string($data['content'])) {
            LayoutContext::push($data['content']);
            $pushed = true;
        }

        try {
            (static function (string $__path, array $__data): void {
                extract($__data, EXTR_SKIP);
                require $__path;
            })($resolvedPath, $data);
        } finally {
            if ($pushed) {
                LayoutContext::pop();
            }
        }
    }
}
