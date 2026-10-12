<?php

declare(strict_types=1);

namespace App\Services;

final class ThreadSlugService
{
    private const TURKISH_MAP = [
        'ç' => 'c', 'Ç' => 'c',
        'ğ' => 'g', 'Ğ' => 'g',
        'ı' => 'i', 'I' => 'i', 'İ' => 'i',
        'ö' => 'o', 'Ö' => 'o',
        'ş' => 's', 'Ş' => 's',
        'ü' => 'u', 'Ü' => 'u',
    ];

    public static function slugify(string $title): string
    {
        if (function_exists('localized_value')) {
            $title = localized_value($title);
        }
        $text = strtr($title, self::TURKISH_MAP);
        $text = mb_strtolower($text, 'UTF-8');
        $text = (string)preg_replace('/[^a-z0-9]+/i', '-', $text);
        $text = (string)preg_replace('/-+/', '-', $text);
        $text = trim($text, '-');

        if (mb_strlen($text, 'UTF-8') > 200) {
            $text = mb_substr($text, 0, 200, 'UTF-8');
            $text = rtrim($text, '-');
        }

        if ($text === '') {
            $text = 'topic';
        }

        return $text;
    }

    public static function generate(string $title, int $id): string
    {
        $base = self::slugify($title);
        return "{$base}-{$id}";
    }

    public static function extractId(string|int|null $slugOrId): ?int
    {
        if ($slugOrId === null) {
            return null;
        }

        if (is_int($slugOrId)) {
            return $slugOrId > 0 ? $slugOrId : null;
        }

        $trimmed = trim($slugOrId);
        if ($trimmed === '' || in_array($trimmed, ['create', 'edit', 'store', 'update', 'delete', 'bookmarks', 'subscriptions'], true)) {
            return null;
        }

        if (ctype_digit($trimmed)) {
            $val = (int)$trimmed;
            return $val > 0 ? $val : null;
        }

        if (preg_match('/-(\d+)$/', $trimmed, $matches)) {
            $val = (int)$matches[1];
            return $val > 0 ? $val : null;
        }

        return null;
    }
}
