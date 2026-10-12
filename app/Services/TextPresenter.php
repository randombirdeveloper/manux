<?php

declare(strict_types=1);

namespace App\Services;

final class TextPresenter
{
    public static function normalizeTitle(string $title, ?string $locale = null): string
    {
        $decoded = html_entity_decode($title, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        if (function_exists('localized_value')) {
            $decoded = localized_value($decoded, $locale);
            if (is_string($decoded) && (str_contains($decoded, '&') || str_contains($decoded, '{'))) {
                $decoded = html_entity_decode($decoded, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $decoded = localized_value($decoded, $locale);
            }
        }
        return sanitize($decoded);
    }

    public static function safeText(string $text, ?string $locale = null): string
    {
        $decoded = html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8');
        if (function_exists('localized_value')) {
            $decoded = localized_value($decoded, $locale);
            if (is_string($decoded) && (str_contains($decoded, '&') || str_contains($decoded, '{'))) {
                $decoded = html_entity_decode($decoded, ENT_QUOTES | ENT_HTML5, 'UTF-8');
                $decoded = localized_value($decoded, $locale);
            }
        }
        return sanitize($decoded);
    }

    public static function pluralize(string $key, int|float $count, array $replace = [], ?string $locale = null): string
    {
        $mergedReplace = array_merge(['count' => $count], $replace);
        if (function_exists('trans_choice')) {
            return trans_choice($key, $count, $mergedReplace, $locale);
        }

        return (string)$count;
    }

    public static function formatMetricCount(int $count): string
    {
        return number_format($count);
    }
}
