<?php

declare(strict_types=1);

namespace App\Domain;

trait TranslatableTrait
{
    public function setTranslation(string $field, string $locale, string $value): void
    {
        $translations = $this->getTranslations($field);
        $translations[$locale] = $value;
        $this->$field = json_encode($translations, JSON_UNESCAPED_UNICODE);
    }

    public function getTranslation(string $field, ?string $locale = null, string $fallbackLocale = 'en'): string
    {
        if (!property_exists($this, $field)) {
            return '';
        }

        $val = $this->$field;
        if (is_array($val)) {
            $translations = $val;
        } elseif (is_string($val) && str_starts_with(trim($val), '{')) {
            $translations = json_decode($val, true) ?? [];
        } else {
            return (string)$val;
        }

        $activeLocale = $locale ?? (function_exists('current_locale') ? current_locale() : LocaleContext::get());
        if (isset($translations[$activeLocale]) && $translations[$activeLocale] !== '') {
            return (string)$translations[$activeLocale];
        }

        $appFallback = (string)(\App\Core\Config::get('localization.fallback') ?? $fallbackLocale);
        if (isset($translations[$appFallback]) && $translations[$appFallback] !== '') {
            return (string)$translations[$appFallback];
        }

        if (isset($translations['tr']) && $translations['tr'] !== '') {
            return (string)$translations['tr'];
        }

        return !empty($translations) ? (string)reset($translations) : '';
    }

    public function getTranslations(string $field): array
    {
        if (!property_exists($this, $field)) {
            return [];
        }

        $val = $this->$field;
        if (is_array($val)) {
            return $val;
        }

        if (is_string($val) && str_starts_with(trim($val), '{')) {
            return json_decode($val, true) ?? [];
        }

        $defaultLocale = function_exists('current_locale') ? current_locale() : 'tr';
        return [$defaultLocale => (string)$val];
    }
}

