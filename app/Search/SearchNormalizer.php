<?php

declare(strict_types=1);

namespace App\Search;

class SearchNormalizer
{
    private static array $turkishMap = [
        'ç' => 'c', 'Ç' => 'c',
        'ğ' => 'g', 'Ğ' => 'g',
        'ı' => 'i', 'I' => 'i', 'İ' => 'i',
        'ö' => 'o', 'Ö' => 'o',
        'ş' => 's', 'Ş' => 's',
        'ü' => 'u', 'Ü' => 'u',
    ];

    public static function normalize(string $text): string
    {
        $text = strtr($text, self::$turkishMap);
        $text = mb_strtolower($text, 'UTF-8');
        return trim((string)preg_replace('/[^\w\s]/u', '', $text));
    }

    public static function tokenize(string $text): array
    {
        $normalized = self::normalize($text);
        $words = preg_split('/\s+/u', $normalized, -1, PREG_SPLIT_NO_EMPTY);
        return is_array($words) ? array_unique($words) : [];
    }
}
