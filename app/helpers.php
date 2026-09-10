<?php

declare(strict_types=1);

use App\Core\Container;
use App\I18n\Translator;

if (!function_exists('app')) {
    function app(?string $abstract = null): mixed
    {
        $container = Container::getInstance();

        if ($abstract === null) {
            return $container;
        }

        return $container->get($abstract);
    }
}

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

if (!function_exists('site_url')) {
    function site_url(string $path = ''): string
    {
        if (isset($_SERVER['HTTP_HOST']) && $_SERVER['HTTP_HOST'] !== '') {
            $scheme = (isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') ? 'https://' : 'http://';
            $baseUrl = rtrim($scheme . $_SERVER['HTTP_HOST'], '/');
        } elseif (getenv('APP_URL') !== false && getenv('APP_URL') !== '') {
            $baseUrl = rtrim((string)getenv('APP_URL'), '/');
        } else {
            static $settingsManager = null;
            if ($settingsManager === null) {
                $settingsManager = new \App\Settings\SettingsSchemaManager();
            }
            $baseUrl = rtrim((string)$settingsManager->getSetting('site_url', 'http://localhost:8080'), '/');
        }
        $path = ltrim($path, '/');
        return $path === '' ? $baseUrl : "{$baseUrl}/{$path}";
    }
}

if (!function_exists('url')) {
    function url(string $path = ''): string
    {
        return site_url($path);
    }
}

if (!function_exists('asset')) {
    function asset(string $path): string
    {
        static $manifest = null;
        $manifest ??= new \App\View\AssetManifest();
        return $manifest->url($path);
    }
}

if (!function_exists('asset_integrity')) {
    function asset_integrity(string $path): string
    {
        static $manifest = null;
        $manifest ??= new \App\View\AssetManifest();
        return $manifest->integrity($path);
    }
}

if (!function_exists('theme_asset')) {
    function theme_asset(string $path, string $theme = 'default'): string
    {
        static $themeManager = null;
        if ($themeManager === null) {
            $themeManager = new \App\View\ThemeManager();
        }
        $cleanPath = ltrim($path, '/');
        $assetPath = str_starts_with($cleanPath, 'assets/') ? $cleanPath : "assets/{$cleanPath}";
        $activeTheme = $themeManager->getActiveTheme();
        if ($theme !== $activeTheme) {
            $themeManager->setActiveTheme($theme);
        }
        $resolved = $themeManager->themeAsset($assetPath);
        if ($theme !== $activeTheme) {
            $themeManager->setActiveTheme($activeTheme);
        }
        return site_url(ltrim($resolved, '/'));
    }
}

if (!function_exists('theme_asset_integrity')) {
    function theme_asset_integrity(string $path, string $theme = 'default'): string
    {
        static $themeManager = null;
        if ($themeManager === null) {
            $themeManager = new \App\View\ThemeManager();
        }
        $cleanPath = ltrim($path, '/');
        $assetPath = str_starts_with($cleanPath, 'assets/') ? $cleanPath : "assets/{$cleanPath}";
        $activeTheme = $themeManager->getActiveTheme();
        if ($theme !== $activeTheme) {
            $themeManager->setActiveTheme($theme);
        }
        $integrity = $themeManager->themeAssetIntegrity($assetPath);
        if ($theme !== $activeTheme) {
            $themeManager->setActiveTheme($activeTheme);
        }
        return $integrity;
    }
}

if (!function_exists('load_partial')) {
    function load_partial(string $name, array $data = []): void
    {
        static $themeManager = null;
        if ($themeManager === null) {
            $themeManager = new \App\View\ThemeManager();
        }
        $cleanName = ltrim($name, '/');
        if (!str_starts_with($cleanName, 'partials/') && !str_contains($cleanName, '/')) {
            $cleanName = "partials/{$cleanName}";
        }
        $partialPath = $themeManager->resolveTemplate($cleanName);
        if (file_exists($partialPath)) {
            if (!empty($data)) {
                extract($data, EXTR_SKIP);
            }
            include $partialPath;
        }
    }
}

if (!function_exists('theme_partial')) {
    function theme_partial(string $name, array $data = []): void
    {
        load_partial($name, $data);
    }
}

if (!function_exists('header_config')) {
    function header_config(?string $key = null, mixed $default = null): mixed
    {
        $instance = \App\View\Theme\HeaderConfig::getInstance();
        if ($key === null) {
            return $instance;
        }
        return $instance->get($key, $default);
    }
}

if (!function_exists('admin_prefix')) {
    function admin_prefix(): string
    {
        static $settingsManager = null;
        if ($settingsManager === null) {
            $settingsManager = new \App\Settings\SettingsSchemaManager();
        }
        $prefix = (string)$settingsManager->getSetting('admin_route_prefix', 'admin');
        $prefix = trim($prefix, '/');
        return $prefix !== '' ? $prefix : 'admin';
    }
}

if (!function_exists('admin_url')) {
    function admin_url(string $path = ''): string
    {
        $prefix = admin_prefix();
        $path = ltrim($path, '/');
        $fullPath = $path !== '' ? "{$prefix}/{$path}" : $prefix;
        return site_url($fullPath);
    }
}

if (!function_exists('route')) {
    function route(string $name, array $params = [], ?string $locale = null): string
    {
        return \App\Core\Routing\RouteCatalog::getDefaultInstance()->resolveUrl($name, $params, $locale);
    }
}

if (!function_exists('render_stat_card')) {
    
    function render_stat_card(
        string $title,
        string|int $value,
        string $icon,
        string $trend,
        string $trendType = 'up',
        string $valueColorClass = 'text-white'
    ): string {
        $trendIcon = match ($trendType) {
            'down' => 'fa-arrow-trend-down',
            'warning' => 'fa-triangle-exclamation',
            'neutral' => 'fa-circle-info',
            'danger' => 'fa-circle-xmark',
            default => 'fa-arrow-trend-up',
        };

        $trendColor = match ($trendType) {
            'down', 'danger' => 'text-rose-400',
            'warning' => 'text-amber-400',
            'neutral' => 'text-slate-400',
            default => 'text-emerald-400',
        };

        return "<div class='stat-card'>
            <div class='stat-card__body'>
                <p class='stat-card__title'>" . htmlspecialchars($title) . "</p>
                <h2 class='stat-card__value {$valueColorClass}'>" . htmlspecialchars((string)$value) . "</h2>
                <p class='stat-card__trend stat-card__trend--{$trendType}'>
                    <i class='fa-solid {$trendIcon}'></i> " . htmlspecialchars($trend) . "
                </p>
            </div>
            <div class='stat-card__icon-box'>
                <i class='{$icon}'></i>
            </div>
        </div>";
    }
}

if (!function_exists('renderStatCard')) {
    function renderStatCard(
        string $title,
        string|int $value,
        string $icon,
        string $trend,
        string $trendType = 'up',
        string $valueColorClass = 'text-white'
    ): string {
        return render_stat_card($title, $value, $icon, $trend, $trendType, $valueColorClass);
    }
}

if (!function_exists('config')) {
    function config(?string $key = null, mixed $default = null): mixed
    {
        if ($key === null) {
            return \App\Core\Config::get('');
        }
        return \App\Core\Config::get($key, $default);
    }
}

if (!function_exists('social_links')) {
    function social_links(): array
    {
        if (!\App\Plugins\SocialMediaPlugin\SocialMediaPlugin::isAttached()) {
            return [];
        }

        $settingsManager = (function_exists('app') && app()->has(\App\Settings\SettingsSchemaManager::class))
            ? app(\App\Settings\SettingsSchemaManager::class)
            : new \App\Settings\SettingsSchemaManager();
        $raw = $settingsManager->getSetting('social_links_data', '');
        $links = [];
        if (is_string($raw) && trim($raw) !== '') {
            $decoded = json_decode($raw, true);
            if (is_array($decoded)) {
                $links = $decoded;
            }
        }
        if (empty($links)) {
            $githubUrl = (string)$settingsManager->getSetting('social_github', '');
            $twitterUrl = (string)$settingsManager->getSetting('social_twitter', '');
            $linkedinUrl = (string)$settingsManager->getSetting('social_linkedin', '');
            if ($githubUrl !== '') { $links[] = ['id' => 'soc_github', 'platform' => 'github', 'url' => $githubUrl, 'sort_order' => 1]; }
            if ($twitterUrl !== '') { $links[] = ['id' => 'soc_twitter', 'platform' => 'x', 'url' => $twitterUrl, 'sort_order' => 2]; }
            if ($linkedinUrl !== '') { $links[] = ['id' => 'soc_linkedin', 'platform' => 'linkedin', 'url' => $linkedinUrl, 'sort_order' => 3]; }
        }
        usort($links, static fn(array $a, array $b): int => ($a['sort_order'] ?? 0) <=> ($b['sort_order'] ?? 0));
        $result = [];
        foreach ($links as $item) {
            $platformKey = strtolower((string)($item['platform'] ?? 'website'));
            $platformEnum = \App\Domain\Enums\SocialPlatform::tryFrom($platformKey) ?? \App\Domain\Enums\SocialPlatform::Website;
            $url = trim((string)($item['url'] ?? ''));
            $isActive = array_key_exists('is_active', $item) ? !empty($item['is_active']) : true;
            if ($url !== '' && $isActive) {
                $result[] = [
                    'id' => (string)($item['id'] ?? ''),
                    'platform' => $platformEnum->value,
                    'label' => $platformEnum->label(),
                    'icon' => $platformEnum->iconClass(),
                    'color' => $platformEnum->color(),
                    'url' => $url,
                    'sort_order' => (int)($item['sort_order'] ?? 0),
                    'is_active' => true,
                ];
            }
        }
        return $result;
    }
}

if (!function_exists('render_social_links')) {
    function render_social_links(string $variant = 'footer'): string
    {
        return \App\Plugins\SocialMediaPlugin\SocialMediaPlugin::render($variant);
    }
}

if (!function_exists('confirmation_dataset')) {
    function confirmation_dataset(string $endpoint, string $method = 'POST'): string
    {
        $escapedEndpoint = htmlspecialchars($endpoint, ENT_QUOTES, 'UTF-8');
        $escapedMethod = htmlspecialchars(strtoupper($method), ENT_QUOTES, 'UTF-8');
        $escapedToken = htmlspecialchars(\App\Http\Middlewares\CsrfMiddleware::getToken(), ENT_QUOTES, 'UTF-8');

        return "data-endpoint='{$escapedEndpoint}' data-method='{$escapedMethod}' data-csrf='{$escapedToken}'";
    }
}

if (!function_exists('plugin_active')) {
    function plugin_active(string $nameOrSlug): bool
    {
        return \App\Plugins\PluginManager::isPluginAttached($nameOrSlug);
    }
}

if (!function_exists('plugin_url')) {
    function plugin_url(string $pluginName, string $routeName, array $params = []): ?string
    {
        if (!\App\Plugins\PluginManager::isPluginAttached($pluginName)) {
            return null;
        }
        return function_exists('route') ? route($routeName, $params) : null;
    }
}

if (!function_exists('plugin_link')) {
    function plugin_link(string $pluginName, string $routeName, string $label, array $attributes = [], array $params = []): string
    {
        if (!\App\Plugins\PluginManager::isPluginAttached($pluginName)) {
            return '';
        }
        $url = function_exists('route') ? route($routeName, $params) : '#';
        $attrStr = '';
        foreach ($attributes as $k => $v) {
            $attrStr .= ' ' . htmlspecialchars((string)$k, ENT_QUOTES, 'UTF-8') . '="' . htmlspecialchars((string)$v, ENT_QUOTES, 'UTF-8') . '"';
        }
        return "<a href='{$url}'{$attrStr}>{$label}</a>";
    }
}

if (!function_exists('render_plugin_hook')) {
    function render_plugin_hook(string $hookName, mixed ...$args): string
    {
        return \App\View\Theme\ThemeHookEngine::getInstance()->renderHook($hookName, $args);
    }
}

if (!function_exists('render_slot')) {
    function render_slot(string $slotName, array $context = []): string
    {
        return \App\View\SlotRegistry::render($slotName, $context);
    }
}

if (!function_exists('register_slot')) {
    function register_slot(string $slotName, string|callable $componentOrCallback, int $priority = 10, array $props = []): void
    {
        \App\View\SlotRegistry::register($slotName, $componentOrCallback, $priority, $props);
    }
}

if (!function_exists('csrf_field')) {
    function csrf_field(): string
    {
        return \App\Http\Middlewares\CsrfMiddleware::getField();
    }
}

if (!function_exists('csrf_token')) {
    function csrf_token(): string
    {
        return \App\Http\Middlewares\CsrfMiddleware::getToken();
    }
}

if (!function_exists('supported_languages')) {
    function supported_languages(?string $currentLocale = null): array
    {
        return \App\I18n\LanguageManager::getInstance()->getLanguages($currentLocale);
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

if (!function_exists('current_user_id')) {
    function current_user_id(): ?int
    {
        return \App\Http\Helpers\WebAuthHelper::getUserId();
    }
}

if (!function_exists('is_logged_in')) {
    function is_logged_in(): bool
    {
        return \App\Http\Helpers\WebAuthHelper::isLoggedIn();
    }
}

if (!function_exists('normalize_fa_icon')) {
    function normalize_fa_icon(?string $icon, string $default = 'fa-folder'): string
    {
        $icon = trim((string)($icon ?? ''));
        if ($icon === '') {
            $icon = $default;
        }
        $icon = (string)preg_replace('/\bfa-fa-/', 'fa-', $icon);
        if (preg_match('/^fa-(solid|regular|brands|light|thin|duotone)\s+/i', $icon)) {
            return $icon;
        }
        if (str_starts_with($icon, 'fa-')) {
            return 'fa-solid ' . $icon;
        }
        if (preg_match('/^[a-z0-9-]+$/i', $icon)) {
            return 'fa-solid fa-' . $icon;
        }
        return $icon;
    }
}

if (!function_exists('is_fa_icon')) {
    function is_fa_icon(?string $icon): bool
    {
        $icon = trim((string)($icon ?? ''));
        if ($icon === '') {
            return true;
        }
        return str_starts_with($icon, 'fa-') || preg_match('/^[a-z0-9-]+$/i', $icon) === 1;
    }
}

if (!function_exists('format_localized_date')) {
    function format_localized_date(?string $dateTime, ?string $locale = null): string
    {
        if (empty($dateTime)) {
            return '';
        }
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

require_once __DIR__ . '/Modules/module_aliases.php';



