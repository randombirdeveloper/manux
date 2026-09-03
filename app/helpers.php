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
        static $settingsManager = null;
        if ($settingsManager === null) {
            $settingsManager = new \App\Settings\SettingsSchemaManager();
        }
        $baseUrl = rtrim((string)$settingsManager->getSetting('site_url', 'http://localhost:8080'), '/');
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
        static $settingsManager = null;
        if ($settingsManager === null) {
            $settingsManager = new \App\Settings\SettingsSchemaManager();
        }
        $themesDir = trim((string)$settingsManager->getSetting('themes_dir', 'themes'), '/');
        $path = ltrim($path, '/');
        return site_url("{$themesDir}/{$theme}/assets/{$path}");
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
        $registry = require __DIR__ . '/../routes/route_registry.php';
        $routeDef = $registry[$name] ?? null;
        if ($routeDef === null) {
            throw new \InvalidArgumentException(__('errors.route_not_found', ['name' => $name]));
        }

        if (($routeDef['scope'] ?? 'web') === 'api') {
            $pathTemplate = (string)$routeDef['path'];
            foreach ($params as $key => $val) {
                $pathTemplate = (string)preg_replace('/\{' . preg_quote((string)$key, '/') . '(?::[^}]+)?\}/', rawurlencode((string)$val), $pathTemplate);
            }
            return site_url($pathTemplate);
        }

        $prefixHref = $routeDef['prefix_href'] ?? '';
        $childHref = $routeDef['href'] ?? '';
        $fallbackPrefixSlug = $routeDef['prefix_slug'] ?? '';
        $fallbackChildSlug = $routeDef['slug'] ?? '';

        $prefix = $prefixHref !== '' ? __($prefixHref, [], $locale) : '';
        if ($prefix === $prefixHref || str_starts_with($prefix, 'routes.')) {
            $prefix = $fallbackPrefixSlug;
        }

        $child = $childHref !== '' ? __($childHref, [], $locale) : '';
        if ($child === $childHref || str_starts_with($child, 'routes.')) {
            $child = $fallbackChildSlug;
        }

        $pathTemplate = '/' . trim(trim($prefix, '/') . '/' . trim($child, '/'), '/');
        if ($pathTemplate === '//') {
            $pathTemplate = '/';
        }

        foreach ($params as $key => $val) {
            $pathTemplate = (string)preg_replace('/\{' . preg_quote((string)$key, '/') . '(?::[^}]+)?\}/', rawurlencode((string)$val), $pathTemplate);
        }

        return site_url($pathTemplate);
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

        return "<div class='bg-dark-surface border border-dark-border rounded-xl p-5 flex items-center justify-between hover:border-brand-600/60 transition-all shadow-md'>
            <div>
                <p class='text-[11px] font-bold uppercase tracking-wider text-dark-muted m-0'>" . htmlspecialchars($title) . "</p>
                <h2 class='text-3xl font-bold {$valueColorClass} m-0 mt-1'>" . htmlspecialchars((string)$value) . "</h2>
                <p class='text-xs {$trendColor} font-medium m-0 mt-2 flex items-center gap-1'>
                    <i class='fa-solid {$trendIcon}'></i> " . htmlspecialchars($trend) . "
                </p>
            </div>
            <div class='w-12 h-12 rounded-xl bg-brand-600/15 text-brand-600 text-xl flex items-center justify-center'>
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

        static $settingsManager = null;
        if ($settingsManager === null) {
            $settingsManager = new \App\Settings\SettingsSchemaManager();
        }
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

require_once __DIR__ . '/Modules/module_aliases.php';



