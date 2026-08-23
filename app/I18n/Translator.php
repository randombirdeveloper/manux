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
        $this->locale = $locale;
        $this->fallbackLocale = $fallbackLocale;
        $this->langPath = $langPath ?? __DIR__ . '/../../lang';
    }

    public function getLocale(): string
    {
        return $this->locale;
    }

    public function setLocale(string $locale): void
    {
        $this->locale = $locale;
    }

    public function getFallbackLocale(): string
    {
        return $this->fallbackLocale;
    }

    public function setFallbackLocale(string $fallbackLocale): void
    {
        $this->fallbackLocale = $fallbackLocale;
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

    private function getLine(string $locale, string $key): ?string
    {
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

        return is_string($array) ? $array : null;
    }

    private function loadGroup(string $locale, string $group): void
    {
        if (isset($this->loaded[$locale][$group])) {
            return;
        }

        $file = "{$this->langPath}/{$locale}/{$group}.php";

        if (file_exists($file)) {
            $this->loaded[$locale][$group] = require $file;
        } else {
            $this->loaded[$locale][$group] = [];
        }
    }

    private function makeReplacements(string $line, array $replace): string
    {
        foreach ($replace as $key => $value) {
            $line = str_replace(
                [':' . $key, '{' . $key . '}'],
                (string)$value,
                $line
            );
        }

        return $line;
    }
}
