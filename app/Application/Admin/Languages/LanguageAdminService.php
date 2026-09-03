<?php

declare(strict_types=1);

namespace App\Application\Admin\Languages;

final class LanguageAdminService
{
    private string $langDir;

    public function __construct(?string $langDir = null)
    {
        $this->langDir = $langDir ?? (dirname(__DIR__, 4) . '/lang');
    }

    public function getLanguages(): array
    {
        $locales = [];
        if (is_dir($this->langDir)) {
            $dirs = scandir($this->langDir) ?: [];
            foreach ($dirs as $d) {
                if ($d !== '.' && $d !== '..' && is_dir($this->langDir . '/' . $d)) {
                    $locales[] = $d;
                }
            }
        }

        if (empty($locales)) {
            $locales = ['en', 'tr', 'de'];
        }

        $names = [
            'en' => ['name' => 'English (US)', 'country' => 'us'],
            'tr' => ['name' => 'Türkçe (TR)', 'country' => 'tr'],
            'de' => ['name' => 'Deutsch (DE)', 'country' => 'de'],
        ];

        $defaultLocale = $this->getDefaultLocale();

        $languages = [];
        foreach ($locales as $code) {
            $info = $names[$code] ?? ['name' => strtoupper($code), 'country' => $code];
            $languages[] = [
                'id' => $code,
                'code' => $code,
                'name' => $info['name'],
                'is_default' => ($code === $defaultLocale),
                'country' => $info['country'],
            ];
        }

        return $languages;
    }

    public function getDefaultLocale(): string
    {
        return $_ENV['APP_LOCALE'] ?? 'tr';
    }
}
