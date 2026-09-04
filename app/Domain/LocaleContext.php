<?php

declare(strict_types=1);

namespace App\Domain;

final class LocaleContext
{
    private static string $currentLocale = 'en';

    public static function get(): string
    {
        return self::$currentLocale;
    }

    public static function set(string $locale): void
    {
        self::$currentLocale = $locale;
    }
}
