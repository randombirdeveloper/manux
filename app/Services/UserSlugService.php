<?php

declare(strict_types=1);

namespace App\Services;

final class UserSlugService
{
    private const TURKISH_MAP = [
        'ç' => 'c', 'Ç' => 'c',
        'ğ' => 'g', 'Ğ' => 'g',
        'ı' => 'i', 'I' => 'i', 'İ' => 'i',
        'ö' => 'o', 'Ö' => 'o',
        'ş' => 's', 'Ş' => 's',
        'ü' => 'u', 'Ü' => 'u',
    ];

    public static function slugify(string $username): string
    {
        $text = strtr($username, self::TURKISH_MAP);
        $text = mb_strtolower($text, 'UTF-8');
        $text = (string)preg_replace('/[^a-z0-9_.-]+/i', '-', $text);
        $text = (string)preg_replace('/-+/', '-', $text);
        $text = trim($text, '-');

        if (mb_strlen($text, 'UTF-8') > 100) {
            $text = mb_substr($text, 0, 100, 'UTF-8');
            $text = rtrim($text, '-');
        }

        if ($text === '') {
            $text = 'user';
        }

        return $text;
    }

    public static function generate(string $username, int $id): string
    {
        $base = self::slugify($username);
        return "{$base}-{$id}";
    }

    public static function parse(string|int|null $input): array
    {
        if ($input === null || is_int($input)) {
            return [null, null];
        }

        $trimmed = trim((string)$input);
        if ($trimmed === '' || ctype_digit($trimmed)) {
            return [null, null];
        }

        if (preg_match('/^(.*?)-(\d+)$/', $trimmed, $matches)) {
            $username = $matches[1];
            if (str_ends_with($username, '-') || str_starts_with($username, '-')) {
                return [null, null];
            }
            $username = trim($username);
            $id = (int)$matches[2];
            if ($id > 0 && $username !== '') {
                return [$username, $id];
            }
        }

        return [null, null];
    }

    public static function extractId(string|int|null $input): ?int
    {
        return self::parse($input)[1];
    }

    public static function extractUsername(string|int|null $input): ?string
    {
        return self::parse($input)[0];
    }
}
