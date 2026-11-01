<?php

declare(strict_types=1);

namespace App\I18n;

final class LanguageManager
{
    private static ?self $instance = null;
    private array $languages = [];
    private string $defaultLocale = 'tr';
    private string $fallbackLocale = 'en';
    private string $langDir;

    public function __construct(?string $langDir = null)
    {
        $this->langDir = $langDir ?? \App\Core\Path::lang();
        $this->loadConfiguration();
        $this->discoverInstalledLanguages();
    }

    public static function getInstance(): self
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public static function resetInstance(): void
    {
        self::$instance = null;
    }

    private function loadConfiguration(): void
    {
        $config = (array)(\App\Core\Config::get('localization') ?? \App\Core\ConfigLoader::loadFile(\App\Core\Path::localizationConfig()));

        $this->defaultLocale = (string)($config['default'] ?? ($_ENV['APP_LOCALE'] ?? 'tr'));
        $this->fallbackLocale = (string)($config['fallback'] ?? 'en');

        if (!empty($config['languages']) && is_array($config['languages'])) {
            foreach ($config['languages'] as $code => $data) {
                if (is_array($data) && !empty($data['enabled'] ?? true)) {
                    $this->languages[(string)$code] = $this->normalizeLanguageData((string)$code, $data);
                }
            }
        }
    }

    private function discoverInstalledLanguages(): void
    {
        if (!is_dir($this->langDir)) {
            return;
        }

        $dirs = scandir($this->langDir) ?: [];
        foreach ($dirs as $dir) {
            if ($dir === '.' || $dir === '..' || !is_dir($this->langDir . '/' . $dir)) {
                continue;
            }

            $code = strtolower($dir);
            if (!isset($this->languages[$code])) {
                $this->languages[$code] = $this->normalizeLanguageData($code, [
                    'code' => $code,
                    'label' => strtoupper($code),
                    'name' => $this->resolveNativeName($code),
                    'country' => $this->resolveCountryCode($code),
                ]);
            }
        }
    }

    private function normalizeLanguageData(string $code, array $data): array
    {
        $country = strtolower((string)($data['country'] ?? $this->resolveCountryCode($code)));
        $name = (string)($data['name'] ?? $this->resolveNativeName($code));
        $label = (string)($data['label'] ?? strtoupper($code));
        $direction = (string)($data['direction'] ?? ($this->isRtl($code) ? 'rtl' : 'ltr'));
        $customFlag = isset($data['flag']) ? (string)$data['flag'] : null;

        return [
            'code' => $code,
            'label' => $label,
            'name' => $name,
            'country' => $country,
            'flag' => $this->resolveFlagUrl($country, $customFlag),
            'direction' => $direction,
            'is_default' => ($code === $this->defaultLocale),
        ];
    }

    private function resolveNativeName(string $code): string
    {
        $map = [
            'tr' => 'Türkçe',
            'en' => 'English',
            'de' => 'Deutsch',
            'fr' => 'Français',
            'es' => 'Español',
            'it' => 'Italiano',
            'ru' => 'Русский',
            'ar' => 'العربية',
            'pt' => 'Português',
            'nl' => 'Nederlands',
            'ja' => '日本語',
            'zh' => '中文',
            'ko' => '한국어',
        ];

        return $map[$code] ?? strtoupper($code);
    }

    private function resolveCountryCode(string $code): string
    {
        $map = [
            'en' => 'us',
            'ja' => 'jp',
            'ko' => 'kr',
            'zh' => 'cn',
            'ar' => 'sa',
            'da' => 'dk',
            'el' => 'gr',
            'cs' => 'cz',
            'sv' => 'se',
        ];

        return $map[$code] ?? $code;
    }

    private function isRtl(string $code): bool
    {
        return in_array($code, ['ar', 'fa', 'he', 'ur'], true);
    }

    public function resolveFlagUrl(string $country, ?string $customFlag = null): string
    {
        if ($customFlag !== null && (str_starts_with($customFlag, 'http://') || str_starts_with($customFlag, 'https://'))) {
            return $customFlag;
        }

        $country = strtolower($country);
        $localThemePath = \App\Core\Path::themes('default/assets/images/flags/' . $country . '.png');
        $publicFlagsPath = \App\Core\Path::public('assets/images/flags/' . $country . '.png');

        if (file_exists($publicFlagsPath)) {
            if (function_exists('asset')) {
                return asset('images/flags/' . $country . '.png');
            }
            return '/assets/images/flags/' . $country . '.png';
        }

        if (file_exists($localThemePath)) {
            if (function_exists('theme_asset')) {
                return theme_asset('images/flags/' . $country . '.png');
            }
            return '/themes/default/assets/images/flags/' . $country . '.png';
        }

        return 'https://flagcdn.com/w40/' . $country . '.png';
    }

    public function getLanguages(?string $currentLocale = null, ?string $currentRouteName = null, array $routeParams = []): array
    {
        $activeLocale = $currentLocale ?? $this->getCurrentLocale();
        $result = [];

        foreach ($this->languages as $code => $data) {
            $item = $data;
            $item['is_active'] = ($code === $activeLocale);
            $item['url'] = $this->getSwitchUrl($code, null, $currentRouteName, $routeParams);
            $result[$code] = $item;
        }

        return $result;
    }

    public function getSupportedLocales(): array
    {
        return array_keys($this->languages);
    }

    public function getDefaultLocale(): string
    {
        return $this->defaultLocale;
    }

    public function getFallbackLocale(): string
    {
        return $this->fallbackLocale;
    }

    public function getCurrentLocale(): string
    {
        if (class_exists(\App\Domain\LocaleContext::class)) {
            $loc = \App\Domain\LocaleContext::get();
            if ($loc !== '' && isset($this->languages[$loc])) {
                return $loc;
            }
        }

        if (session_status() === PHP_SESSION_ACTIVE || isset($_SESSION)) {
            if (!empty($_SESSION['locale']) && is_string($_SESSION['locale']) && isset($this->languages[$_SESSION['locale']])) {
                return (string)$_SESSION['locale'];
            }
            if (!empty($_SESSION['lang']) && is_string($_SESSION['lang']) && isset($this->languages[$_SESSION['lang']])) {
                return (string)$_SESSION['lang'];
            }
        }

        if (!empty($_COOKIE['app_locale']) && is_string($_COOKIE['app_locale']) && isset($this->languages[$_COOKIE['app_locale']])) {
            return (string)$_COOKIE['app_locale'];
        }
        if (!empty($_COOKIE['locale']) && is_string($_COOKIE['locale']) && isset($this->languages[$_COOKIE['locale']])) {
            return (string)$_COOKIE['locale'];
        }

        return $this->defaultLocale;
    }

    public function getLanguage(string $code, ?string $currentLocale = null, ?string $currentRouteName = null, array $routeParams = []): ?array
    {
        $activeLocale = $currentLocale ?? $this->getCurrentLocale();
        if (!isset($this->languages[$code])) {
            return null;
        }

        $data = $this->languages[$code];
        $data['is_active'] = ($code === $activeLocale);
        $data['url'] = $this->getSwitchUrl($code, null, $currentRouteName, $routeParams);
        return $data;
    }

    public function getSwitchUrl(
        string $code,
        ?string $currentQuery = null,
        ?string $currentRouteName = null,
        array $routeParams = []
    ): string {
        $params = [];
        if ($currentQuery !== null) {
            parse_str(ltrim($currentQuery, '?'), $params);
        } elseif (isset($_SERVER['QUERY_STRING']) && is_string($_SERVER['QUERY_STRING'])) {
            parse_str($_SERVER['QUERY_STRING'], $params);
        }

        unset($params['_csrf'], $params['csrf_token'], $params['token']);
        $params['lang'] = $code;
        unset($params['locale']);

        if ($currentRouteName !== null && function_exists('route')) {
            try {
                $url = route($currentRouteName, $routeParams, $code);
                if (str_contains($url, '{') || str_contains($url, '%7B') || str_contains($url, '}')) {
                    throw new \InvalidArgumentException('Unresolved route parameters in URL: ' . $url);
                }
                $parts = explode('?', $url, 2);
                $baseUrl = $parts[0];
                $path = parse_url($baseUrl, PHP_URL_PATH);
                if ($path === null || $path === '') {
                    $baseUrl = rtrim($baseUrl, '/') . '/';
                }
                if (isset($parts[1])) {
                    $urlParams = [];
                    parse_str($parts[1], $urlParams);
                    $params = array_merge($urlParams, $params);
                }
                return $baseUrl . '?' . http_build_query($params);
            } catch (\Throwable) {
                return '?' . http_build_query($params);
            }
        }

        return '?' . http_build_query($params);
    }

    public function registerLanguage(string $code, array $data): void
    {
        $code = strtolower(trim($code));
        $this->languages[$code] = $this->normalizeLanguageData($code, $data);
    }
}
