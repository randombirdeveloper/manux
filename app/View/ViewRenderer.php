<?php

declare(strict_types=1);

namespace App\View;

final class ViewRenderer
{
    public static function capture(string $filePath, array $data = []): string
    {
        if (!file_exists($filePath)) {
            return '';
        }

        ob_start();
        (static function (string $__path, array $__data): void {
            extract($__data, EXTR_SKIP);
            require $__path;
        })($filePath, $data);

        return (string) ob_get_clean();
    }

    public static function include(string $filePath, array $data = []): void
    {
        if (!file_exists($filePath)) {
            return;
        }

        (static function (string $__path, array $__data): void {
            extract($__data, EXTR_SKIP);
            require $__path;
        })($filePath, $data);
    }
}
