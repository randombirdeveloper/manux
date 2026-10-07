<?php

declare(strict_types=1);

use App\Core\Container;
use App\I18n\Translator;

if (!function_exists('current_locale')) {
    function current_locale(): string
    {
        if (class_exists(\App\Domain\LocaleContext::class)) {
            $loc = \App\Domain\LocaleContext::get();
            if ($loc !== '') {
                return $loc;
            }
        }
        if (function_exists('app') && app()->has(Translator::class)) {
            return app()->get(Translator::class)->getLocale();
        }
        return (string)($_SESSION['locale'] ?? ($_SESSION['lang'] ?? 'tr'));
    }
}

if (!function_exists('__')) {
    function __(string $key, array $replace = [], ?string $locale = null): string
    {
        if (app()->has(Translator::class)) {
            $translator = app()->get(Translator::class);
            return $translator->trans($key, $replace, $locale);
        }

        static $fallbackTranslator = null;
        if ($fallbackTranslator === null) {
            $fallbackTranslator = new Translator();
        }
        return $fallbackTranslator->trans($key, $replace, $locale);
    }
}

if (!function_exists('trans')) {
    function trans(string $key, array $replace = [], ?string $locale = null): string
    {
        return __($key, $replace, $locale);
    }
}

if (!function_exists('trans_choice')) {
    function trans_choice(string $key, int|float $number, array $replace = [], ?string $locale = null): string
    {
        if (app()->has(Translator::class)) {
            $translator = app()->get(Translator::class);
            return $translator->choice($key, $number, $replace, $locale);
        }

        static $fallbackTranslator = null;
        if ($fallbackTranslator === null) {
            $fallbackTranslator = new Translator();
        }
        return $fallbackTranslator->choice($key, $number, $replace, $locale);
    }
}

if (!function_exists('supported_languages')) {
    function supported_languages(?string $currentLocale = null, ?string $currentRouteName = null, array $routeParams = []): array
    {
        return \App\I18n\LanguageManager::getInstance()->getLanguages($currentLocale, $currentRouteName, $routeParams);
    }
}

if (!function_exists('supported_locales')) {
    function supported_locales(): array
    {
        $locales = \App\Core\Config::get('localization.locales') ?? \App\Core\Config::get('app.supported_locales');
        if (is_array($locales) && !empty($locales)) {
            return array_values($locales);
        }
        return \App\I18n\LanguageManager::getInstance()->getSupportedLocales();
    }
}

if (!function_exists('current_language')) {
    function current_language(): array
    {
        $manager = \App\I18n\LanguageManager::getInstance();
        $currentLocale = $manager->getCurrentLocale();
        return $manager->getLanguage($currentLocale) ?? [
            'code' => $currentLocale,
            'label' => strtoupper($currentLocale),
            'name' => strtoupper($currentLocale),
            'country' => $currentLocale,
            'flag' => $manager->resolveFlagUrl($currentLocale),
            'direction' => 'ltr',
            'is_default' => true,
            'is_active' => true,
            'url' => $manager->getSwitchUrl($currentLocale),
        ];
    }
}

if (!function_exists('language_switch_url')) {
    function language_switch_url(string $code, ?string $currentQuery = null): string
    {
        return \App\I18n\LanguageManager::getInstance()->getSwitchUrl($code, $currentQuery);
    }
}

if (!function_exists('date_formatter')) {
    function date_formatter(): \App\I18n\DateTimeFormatterInterface
    {
        if (function_exists('app') && app()->has(\App\I18n\DateTimeFormatterInterface::class)) {
            return app()->get(\App\I18n\DateTimeFormatterInterface::class);
        }
        static $instance = null;
        if ($instance === null) {
            $instance = new \App\I18n\IntlDateTimeFormatterAdapter();
        }
        return $instance;
    }
}

if (!function_exists('format_date_role')) {
    function format_date_role(
        mixed $dateTime,
        string $role = \App\I18n\DateTimeFormatterInterface::ROLE_DATE_TIME,
        ?string $locale = null,
        ?string $timezone = null,
        ?array $options = null
    ): string {
        return date_formatter()->format($dateTime, $role, $locale, $timezone, $options);
    }
}

if (!function_exists('format_date_semantic')) {
    function format_date_semantic(
        mixed $dateTime,
        string $role = \App\I18n\DateTimeFormatterInterface::ROLE_DATE_TIME,
        ?string $locale = null,
        ?string $timezone = null,
        ?array $options = null
    ): string {
        return date_formatter()->formatSemantic($dateTime, $role, $locale, $timezone, $options);
    }
}

if (!function_exists('format_localized_date')) {
    function format_localized_date(?string $dateTime, ?string $locale = null): string
    {
        if (empty($dateTime)) {
            return '';
        }

        $formatter = date_formatter();
        if ($formatter instanceof \App\I18n\IntlDateTimeFormatterAdapter) {
            $policy = $formatter->getActivePolicy();
            if ($policy->isLegacyDate()) {
                $ts = strtotime($dateTime);
                if ($ts === false || $ts <= 0) {
                    return (string)$dateTime;
                }
                $loc = strtolower((string)($locale ?? ($_SESSION['locale'] ?? (function_exists('current_locale') ? current_locale() : 'tr'))));
                if ($loc === 'tr') {
                    $monthsTr = [
                        1 => 'Oca', 2 => 'Şub', 3 => 'Mar', 4 => 'Nis',
                        5 => 'May', 6 => 'Haz', 7 => 'Tem', 8 => 'Ağu',
                        9 => 'Eyl', 10 => 'Eki', 11 => 'Kas', 12 => 'Ara'
                    ];
                    $m = (int)date('n', $ts);
                    $day = date('j', $ts);
                    $year = date('Y', $ts);
                    return $day . ' ' . ($monthsTr[$m] ?? date('M', $ts)) . ' ' . $year;
                }
                return date('M j, Y', $ts);
            }
        }

        return $formatter->format($dateTime, \App\I18n\DateTimeFormatterInterface::ROLE_DATE, $locale);
    }
}

if (!function_exists('localized_value')) {
    function localized_value(mixed $value, ?string $locale = null): string
    {
        if ($value === null) {
            return '';
        }

        if (is_array($value)) {
            $loc = $locale ?? current_locale();
            if (isset($value[$loc]) && is_string($value[$loc]) && trim($value[$loc]) !== '') {
                return trim($value[$loc]);
            }
            $fallback = (string)(\App\Core\Config::get('localization.fallback') ?? 'en');
            if (isset($value[$fallback]) && is_string($value[$fallback]) && trim($value[$fallback]) !== '') {
                return trim($value[$fallback]);
            }
            $first = reset($value);
            return is_string($first) ? trim($first) : '';
        }

        if (!is_string($value) || trim($value) === '') {
            return (string)$value;
        }

        $trimmed = trim($value);
        if (!str_starts_with($trimmed, '{') || !str_ends_with($trimmed, '}')) {
            return $trimmed;
        }

        $decoded = json_decode($trimmed, true);
        if (!is_array($decoded)) {
            return $trimmed;
        }

        $loc = $locale ?? current_locale();
        if (isset($decoded[$loc]) && is_string($decoded[$loc]) && trim($decoded[$loc]) !== '') {
            return trim($decoded[$loc]);
        }

        $fallback = (string)(\App\Core\Config::get('localization.fallback') ?? 'en');
        if (isset($decoded[$fallback]) && is_string($decoded[$fallback]) && trim($decoded[$fallback]) !== '') {
            return trim($decoded[$fallback]);
        }

        $first = reset($decoded);
        return is_string($first) ? trim($first) : '';
    }
}

if (!function_exists('universal')) {
    function universal(string $key, array $replace = []): mixed
    {
        return \App\Core\I18n\UniversalCatalog::getDefaultInstance()->get($key, $replace);
    }
}
