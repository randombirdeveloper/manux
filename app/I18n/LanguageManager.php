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
        $this->langDir = $langDir ?? (dirname(__DIR__, 2) . '/lang');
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
        $config = [];
        $configFile = dirname(__DIR__, 2) . '/config/localization.php';
        if (file_exists($configFile)) {
            $loaded = require $configFile;
            if (is_array($loaded)) {
                $config = $loaded;
            }
        }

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
        $localThemePath = dirname(__DIR__, 2) . '/themes/default/assets/images/flags/' . $country . '.png';
        $publicFlagsPath = dirname(__DIR__, 2) . '/public/assets/images/flags/' . $country . '.png';

        if (file_exists($localThemePath) || file_exists($publicFlagsPath)) {
            if (function_exists('theme_asset')) {
                return theme_asset('images/flags/' . $country . '.png');
            }
            return '/themes/default/assets/images/flags/' . $country . '.png';
        }

        return 'https://flagcdn.com/w40/' . $country . '.png';
    }

    public function getLanguages(?string $currentLocale = null): array
    {
        $activeLocale = $currentLocale ?? $this->getCurrentLocale();
        $result = [];

        foreach ($this->languages as $code => $data) {
            $item = $data;
            $item['is_active'] = ($code === $activeLocale);
            $item['url'] = $this->getSwitchUrl($code);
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

    public function getLanguage(string $code, ?string $currentLocale = null): ?array
    {
        $activeLocale = $currentLocale ?? $this->getCurrentLocale();
        if (!isset($this->languages[$code])) {
            return null;
        }

        $data = $this->languages[$code];
        $data['is_active'] = ($code === $activeLocale);
        $data['url'] = $this->getSwitchUrl($code);
        return $data;
    }

    public function getSwitchUrl(string $code, ?string $currentQuery = null): string
    {
        $params = [];
        if ($currentQuery !== null) {
            parse_str(ltrim($currentQuery, '?'), $params);
        } elseif (isset($_SERVER['QUERY_STRING']) && is_string($_SERVER['QUERY_STRING'])) {
            parse_str($_SERVER['QUERY_STRING'], $params);
        }

        $params['lang'] = $code;
        return '?' . http_build_query($params);
    }

    public function registerLanguage(string $code, array $data): void
    {
        $code = strtolower(trim($code));
        $this->languages[$code] = $this->normalizeLanguageData($code, $data);
    }
}
