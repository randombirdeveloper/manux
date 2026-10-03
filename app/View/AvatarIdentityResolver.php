<?php

declare(strict_types=1);

namespace App\View;

final class AvatarIdentityResolver
{
    public const PALETTE_COUNT = 8;

    public static function resolveInitials(string $name): string
    {
        $clean = trim($name);
        if ($clean === '') {
            return 'U';
        }

        $clean = str_replace(['i', 'ı', 'ç', 'ğ', 'ö', 'ş', 'ü'], ['İ', 'I', 'Ç', 'Ğ', 'Ö', 'Ş', 'Ü'], $clean);
        $clean = mb_strtoupper($clean, 'UTF-8');

        $words = preg_split('/\s+/u', $clean);
        if ($words === false || count($words) === 0 || empty($words[0])) {
            return 'U';
        }

        if (count($words) === 1) {
            $word = $words[0];
            $length = mb_strlen($word, 'UTF-8');
            return mb_substr($word, 0, min(2, $length), 'UTF-8');
        }

        $firstWord = $words[0];
        $lastWord = end($words);
        $firstChar = mb_substr($firstWord, 0, 1, 'UTF-8');
        $lastChar = mb_substr($lastWord, 0, 1, 'UTF-8');

        return $firstChar . $lastChar;
    }

    public static function resolvePaletteIndex(string $name, ?int $userId = null): int
    {
        $clean = trim($name);
        if ($clean !== '') {
            $clean = str_replace(['i', 'ı', 'ç', 'ğ', 'ö', 'ş', 'ü'], ['İ', 'I', 'Ç', 'Ğ', 'Ö', 'Ş', 'Ü'], $clean);
            $clean = mb_strtoupper($clean, 'UTF-8');
            return (abs(crc32($clean)) % self::PALETTE_COUNT) + 1;
        }

        if ($userId !== null && $userId > 0) {
            return (abs(crc32((string)$userId)) % self::PALETTE_COUNT) + 1;
        }

        return 1;
    }

    public static function normalizeName(string $name): string
    {
        $clean = trim($name);
        if ($clean === '') {
            return '';
        }

        $clean = str_replace(['i', 'ı', 'ç', 'ğ', 'ö', 'ş', 'ü'], ['İ', 'I', 'Ç', 'Ğ', 'Ö', 'Ş', 'Ü'], $clean);
        return mb_strtoupper($clean, 'UTF-8');
    }
}
