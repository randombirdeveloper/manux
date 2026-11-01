<?php

declare(strict_types=1);

namespace App\I18n;

class Translator
{
    private string $locale;
    private bool $localeExplicitlySet = false;
    private string $fallbackLocale;
    private string $langPath;
    private array $loaded = [];
    private array $lineCache = [];
    private array $overrideCache = [];
    private int $syncedRegistryVersion = -1;
    private static array $sharedLoaded = [];
    private static array $sharedLineCache = [];
    private static int $sharedRegistryVersion = -1;
    private ?\App\Modules\Experience\Domain\Repository\TranslationOverrideRepositoryInterface $overrideRepo = null;
    private bool $overrideRepoResolved = false;

    public function __construct(string $locale = 'en', string $fallbackLocale = 'en', ?string $langPath = null)
    {
        $hasSessionLocale = false;
        if (isset($_SESSION['locale']) && is_string($_SESSION['locale']) && $_SESSION['locale'] !== '') {
            $locale = $_SESSION['locale'];
            $hasSessionLocale = true;
        } elseif (isset($_SESSION['lang']) && is_string($_SESSION['lang']) && $_SESSION['lang'] !== '') {
            $locale = $_SESSION['lang'];
            $hasSessionLocale = true;
        } elseif (func_num_args() >= 1) {
            $this->localeExplicitlySet = true;
        }

        $this->locale = $locale;
        $this->fallbackLocale = $fallbackLocale;
        $this->langPath = $langPath ?? \App\Core\Path::lang();

        if ($hasSessionLocale || $this->localeExplicitlySet) {
            \App\Domain\LocaleContext::set($this->locale);
        } elseif (\App\Domain\LocaleContext::get() === '') {
            \App\Domain\LocaleContext::set($this->locale);
        }
    }

    public function getLocale(): string
    {
        return $this->resolveEffectiveLocale(null);
    }

    public function setLocale(string $locale): void
    {
        $this->locale = $locale;
        $this->localeExplicitlySet = true;
        \App\Domain\LocaleContext::set($locale);
    }

    private function resolveEffectiveLocale(?string $locale): string
    {
        if ($locale !== null) {
            return $locale;
        }
        if (!$this->localeExplicitlySet) {
            if (isset($_SESSION['locale']) && is_string($_SESSION['locale']) && $_SESSION['locale'] !== '') {
                return $_SESSION['locale'];
            }
            if (isset($_SESSION['lang']) && is_string($_SESSION['lang']) && $_SESSION['lang'] !== '') {
                return $_SESSION['lang'];
            }
        }
        return $this->locale;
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
        $targetLocale = $this->resolveEffectiveLocale($locale);

        $line = $this->getLine($targetLocale, $key);

        if ($line === null && $targetLocale !== $this->fallbackLocale) {
            $line = $this->getLine($this->fallbackLocale, $key);
        }

        return $line !== null;
    }

    public function trans(string $key, array $replace = [], ?string $locale = null): string
    {
        $targetLocale = $this->resolveEffectiveLocale($locale);

        $line = $this->getLine($targetLocale, $key);

        if ($line === null && $targetLocale !== $this->fallbackLocale) {
            $line = $this->getLine($this->fallbackLocale, $key);
        }

        if ($line === null) {
            return $key;
        }

        if ($replace === []) {
            return $line;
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

        $isDefaultPath = ($this->langPath === \App\Core\Path::lang());
        if ($isDefaultPath) {
            $regVersion = \App\Core\I18n\TranslationSourceRegistry::getDefaultInstance()->getVersion();
            if (self::$sharedRegistryVersion !== $regVersion) {
                self::$sharedLoaded = [];
                self::$sharedLineCache = [];
                self::$sharedRegistryVersion = $regVersion;
            }
            if ($this->syncedRegistryVersion !== $regVersion) {
                $this->loaded = &self::$sharedLoaded;
                $this->lineCache = &self::$sharedLineCache;
                $this->syncedRegistryVersion = $regVersion;
            }
        }

        if (isset($this->lineCache[$locale]) && array_key_exists($key, $this->lineCache[$locale])) {
            return $this->lineCache[$locale][$key];
        }

        $parts = explode('.', $key);
        $group = array_shift($parts);

        $this->loadGroup($locale, $group);

        if (!isset($this->loaded[$locale][$group])) {
            return $this->lineCache[$locale][$key] = null;
        }

        $array = $this->loaded[$locale][$group];

        foreach ($parts as $segment) {
            if (is_array($array) && array_key_exists($segment, $array)) {
                $array = $array[$segment];
            } else {
                return $this->lineCache[$locale][$key] = null;
            }
        }

        if (is_array($array) && isset($array['title']) && is_string($array['title'])) {
            return $this->lineCache[$locale][$key] = $array['title'];
        }

        return $this->lineCache[$locale][$key] = (is_string($array) ? $array : null);
    }

    private function loadGroup(string $locale, string $group): void
    {
        $safeLocale = \App\Security\PathSanitizer::sanitizeFilename($locale);
        $safeGroup = \App\Security\PathSanitizer::sanitizeFilename($group);

        if (isset($this->loaded[$safeLocale][$safeGroup])) {
            return;
        }

        $defaultLangPath = \App\Core\Path::lang();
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

        $this->loaded[$safeLocale][$safeGroup] = is_file($file) ? (array)\App\Core\ConfigLoader::loadFile($file) : [];

        if ($safeLocale !== $locale || $safeGroup !== $group) {
            $this->loaded[$locale][$group] = $this->loaded[$safeLocale][$safeGroup];
        }
    }

    private function makeReplacements(string $line, array $replace): string
    {
        if (count($replace) > 1) {
            uksort($replace, static fn (string|int $left, string|int $right): int => strlen((string)$right) <=> strlen((string)$left));
        }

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
        if (PHP_SAPI === 'cli' || !function_exists('app')) {
            return null;
        }

        if (!$this->overrideRepoResolved) {
            $this->overrideRepoResolved = true;
            try {
                $container = app();
                if ($container->hasBindingOrInstance(\App\Modules\Experience\Domain\Repository\TranslationOverrideRepositoryInterface::class)) {
                    $resolved = $container->get(\App\Modules\Experience\Domain\Repository\TranslationOverrideRepositoryInterface::class);
                    if ($resolved instanceof \App\Modules\Experience\Domain\Repository\TranslationOverrideRepositoryInterface) {
                        $this->overrideRepo = $resolved;
                    }
                }
            } catch (\Throwable) {
                $this->overrideRepo = null;
            }
        }

        if ($this->overrideRepo === null) {
            return null;
        }

        $tenant = isset($_SESSION['tenant_id']) ? (string)$_SESSION['tenant_id'] : 'default';
        $theme = isset($_SESSION['theme']) ? (string)$_SESSION['theme'] : 'default';
        $scopeKey = "{$tenant}_{$theme}_{$locale}";
        if (!array_key_exists($scopeKey, $this->overrideCache)) {
            try {
                $this->overrideCache[$scopeKey] = $this->overrideRepo->getOverrides($locale, $theme, $tenant);
            } catch (\Throwable) {
                $this->overrideCache[$scopeKey] = [];
            }
        }

        return $this->overrideCache[$scopeKey][$key] ?? null;
    }
}
