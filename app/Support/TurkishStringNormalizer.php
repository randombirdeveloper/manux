<?php

declare(strict_types=1);

namespace App\Support;

final class TurkishStringNormalizer
{
    private static array $upperToLower = [
        'I' => 'ı',
        'İ' => 'i',
        'Ğ' => 'ğ',
        'Ü' => 'ü',
        'Ş' => 'ş',
        'Ö' => 'ö',
        'Ç' => 'ç',
    ];

    private static array $lowerToUpper = [
        'ı' => 'I',
        'i' => 'İ',
        'ğ' => 'Ğ',
        'ü' => 'Ü',
        'ş' => 'Ş',
        'ö' => 'Ö',
        'ç' => 'Ç',
    ];

    public static function toLower(string $str): string
    {
        $converted = strtr($str, self::$upperToLower);
        return mb_strtolower($converted, 'UTF-8');
    }

    public static function toUpper(string $str): string
    {
        $converted = strtr($str, self::$lowerToUpper);
        return mb_strtoupper($converted, 'UTF-8');
    }

    public static function normalize(string $query): string
    {
        $trimmed = trim($query);
        if ($trimmed === '') {
            return '';
        }

        $lower = self::toLower($trimmed);
        return (string)preg_replace('/\s+/', ' ', $lower);
    }
}
