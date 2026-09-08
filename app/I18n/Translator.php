<?php

declare(strict_types=1);

namespace App\I18n;

class Translator
{
    private string $locale;
    private string $fallbackLocale;
    private string $langPath;
    private array $loaded = [];

    public function __construct(string $locale = 'en', string $fallbackLocale = 'en', ?string $langPath = null)
    {
        if (isset($_SESSION['locale']) && is_string($_SESSION['locale']) && $_SESSION['locale'] !== '') {
            $locale = $_SESSION['locale'];
        } elseif (isset($_SESSION['lang']) && is_string($_SESSION['lang']) && $_SESSION['lang'] !== '') {
            $locale = $_SESSION['lang'];
        }

        $this->locale = $locale;
        $this->fallbackLocale = $fallbackLocale;
        $this->langPath = $langPath ?? __DIR__ . '/../../lang';

        \App\Domain\LocaleContext::set($this->locale);
    }

    public function getLocale(): string
    {
        return $this->locale;
    }

    public function setLocale(string $locale): void
    {
        $this->locale = $locale;
        \App\Domain\LocaleContext::set($locale);
    }

    public function getFallbackLocale(): string
    {
        return $this->fallbackLocale;
    }

    public function setFallbackLocale(string $fallbackLocale): void
    {
        $this->fallbackLocale = $fallbackLocale;
    }

    public function has(string $key, ?string $locale = null): bool
    {
        $targetLocale = $locale ?? $this->locale;

        $line = $this->getLine($targetLocale, $key);

        if ($line === null && $targetLocale !== $this->fallbackLocale) {
            $line = $this->getLine($this->fallbackLocale, $key);
        }

        return $line !== null;
    }

    public function trans(string $key, array $replace = [], ?string $locale = null): string
    {
        $targetLocale = $locale ?? $this->locale;

        $line = $this->getLine($targetLocale, $key);

        if ($line === null && $targetLocale !== $this->fallbackLocale) {
            $line = $this->getLine($this->fallbackLocale, $key);
        }

        if ($line === null) {
            return $key;
        }

        return $this->makeReplacements($line, $replace);
    }

    public function choice(string $key, int|float $number, array $replace = [], ?string $locale = null): string
    {
        $replace['count'] = $replace['count'] ?? $number;
        $line = $this->trans($key, $replace, $locale);

        if (str_contains($line, '|')) {
            $segments = explode('|', $line);

            foreach ($segments as $segment) {
                $trimmed = trim($segment);
                if (preg_match('/^\{(\d+)\}\s*(.*)$/', $trimmed, $matches)) {
                    if ((int)$matches[1] === (int)$number) {
                        return $this->makeReplacements($matches[2], $replace);
                    }
                } elseif (preg_match('/^\[(\d+|\*),(\d+|\*)\]\s*(.*)$/', $trimmed, $matches)) {
                    $min = $matches[1] === '*' ? -PHP_INT_MAX : (int)$matches[1];
                    $max = $matches[2] === '*' ? PHP_INT_MAX : (int)$matches[2];
                    if ($number >= $min && $number <= $max) {
                        return $this->makeReplacements($matches[3], $replace);
                    }
                }
            }

            $count = count($segments);
            if ($count === 3) {
                if ($number == 0) {
                    $line = $segments[0];
                } elseif ($number == 1) {
                    $line = $segments[1];
                } else {
                    $line = $segments[2];
                }
            } elseif ($count === 2) {
                if ($number == 1) {
                    $line = $segments[0];
                } else {
                    $line = $segments[1];
                }
            }
        }

        return $this->makeReplacements(trim($line), $replace);
    }

    private function getLine(string $locale, string $key): ?string
    {
        $override = $this->resolveDbOverride($locale, $key);
        if ($override !== null) {
            return $override;
        }

        $parts = explode('.', $key);
        $group = array_shift($parts);

        $this->loadGroup($locale, $group);

        if (!isset($this->loaded[$locale][$group])) {
            return null;
        }

        $array = $this->loaded[$locale][$group];

        foreach ($parts as $segment) {
            if (is_array($array) && array_key_exists($segment, $array)) {
                $array = $array[$segment];
            } else {
                return null;
            }
        }

        if (is_array($array) && isset($array['title']) && is_string($array['title'])) {
            return $array['title'];
        }

        return is_string($array) ? $array : null;
    }

    private function loadGroup(string $locale, string $group): void
    {
        $safeLocale = \App\Security\PathSanitizer::sanitizeFilename($locale);
        $safeGroup = \App\Security\PathSanitizer::sanitizeFilename($group);

        if (isset($this->loaded[$safeLocale][$safeGroup])) {
            return;
        }

        $defaultLangPath = __DIR__ . '/../../lang';
        if ($this->langPath === $defaultLangPath) {
            $sourceRegistry = \App\Core\I18n\TranslationSourceRegistry::getDefaultInstance();
            if ($sourceRegistry->hasGroup($safeLocale, $safeGroup)) {
                $this->loaded[$safeLocale][$safeGroup] = $sourceRegistry->getGroup($safeLocale, $safeGroup);
                if ($safeLocale !== $locale || $safeGroup !== $group) {
                    $this->loaded[$locale][$group] = $this->loaded[$safeLocale][$safeGroup];
                }
                return;
            }
        }

        $file = "{$this->langPath}/{$safeLocale}/{$safeGroup}.php";

        if (file_exists($file)) {
            $this->loaded[$safeLocale][$safeGroup] = require $file;
        } else {
            $this->loaded[$safeLocale][$safeGroup] = [];
        }

        if ($safeLocale !== $locale || $safeGroup !== $group) {
            $this->loaded[$locale][$group] = $this->loaded[$safeLocale][$safeGroup];
        }
    }

    private function makeReplacements(string $line, array $replace): string
    {
        uksort($replace, static fn(string|int $left, string|int $right): int => strlen((string)$right) <=> strlen((string)$left));

        foreach ($replace as $key => $value) {
            $line = str_replace(
                [':' . $key, '{' . $key . '}'],
                (string)$value,
                $line
            );
        }

        return $line;
    }

    private function resolveDbOverride(string $locale, string $key): ?string
    {
        if (!function_exists('app')) {
            return null;
        }

        try {
            if (app()->has(\App\Modules\Experience\Domain\Repository\TranslationOverrideRepositoryInterface::class)) {
                $repo = app(\App\Modules\Experience\Domain\Repository\TranslationOverrideRepositoryInterface::class);
                $tenant = isset($_SESSION['tenant_id']) ? (string)$_SESSION['tenant_id'] : 'default';
                $theme = isset($_SESSION['theme']) ? (string)$_SESSION['theme'] : 'default';
                return $repo->getOverride($locale, $key, $theme, $tenant);
            }
        } catch (\Throwable) {
            return null;
        }

        return null;
    }
}
