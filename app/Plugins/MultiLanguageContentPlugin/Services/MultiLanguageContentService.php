<?php

declare(strict_types=1);

namespace App\Plugins\MultiLanguageContentPlugin\Services;

use App\Core\Config;
use App\Plugins\MultiLanguageContentPlugin\MultiLanguageContentPlugin;

final class MultiLanguageContentService
{
    public function getSupportedLanguages(): array
    {
        $languages = Config::get('localization.languages');
        if (is_array($languages) && !empty($languages)) {
            return $languages;
        }

        $locales = Config::get('localization.locales') ?? Config::get('app.supported_locales') ?? ['tr', 'en', 'de'];
        $result = [];
        foreach ($locales as $locale) {
            $result[$locale] = [
                'code' => $locale,
                'label' => strtoupper($locale),
                'name' => strtoupper($locale),
                'direction' => 'ltr',
                'enabled' => true,
            ];
        }

        return $result;
    }

    public function encodeTranslations(array|string $input): string
    {
        if (is_string($input)) {
            $trimmed = trim($input);
            if (str_starts_with($trimmed, '{') && str_ends_with($trimmed, '}')) {
                $decoded = json_decode($trimmed, true);
                if (is_array($decoded)) {
                    return $this->cleanAndEncodeArray($decoded);
                }
            }
            return $trimmed;
        }

        return $this->cleanAndEncodeArray($input);
    }

    public function decodeTranslations(mixed $raw): array
    {
        if (is_array($raw)) {
            return $raw;
        }

        if (!is_string($raw) || trim($raw) === '') {
            return [];
        }

        $trimmed = trim($raw);
        if (str_starts_with($trimmed, '{') && str_ends_with($trimmed, '}')) {
            $decoded = json_decode($trimmed, true);
            if (is_array($decoded)) {
                return $decoded;
            }
        }

        $defaultLocale = function_exists('current_locale') ? current_locale() : 'tr';
        return [$defaultLocale => $trimmed];
    }

    public function resolve(mixed $raw, ?string $locale = null): string
    {
        return localized_value($raw, $locale);
    }

    public function isEnabled(): bool
    {
        return MultiLanguageContentPlugin::isAttached();
    }

    private function cleanAndEncodeArray(array $values): string
    {
        $clean = [];
        foreach ($values as $loc => $val) {
            if (is_string($val) && trim($val) !== '') {
                $clean[(string)$loc] = trim($val);
            }
        }

        if (empty($clean)) {
            return '';
        }

        $encoded = json_encode($clean, JSON_UNESCAPED_UNICODE);
        return $encoded !== false ? $encoded : '';
    }
}
