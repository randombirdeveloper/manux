<?php

declare(strict_types=1);

namespace App\Adapters\Template\Twig;

use App\Core\FileLoader;
use App\Core\Path;

final class TwigFunctionRuntime
{
    public function fileInclude(array $context, string $nameOrPath, array $data = []): string
    {
        if ($nameOrPath === '' || str_contains($nameOrPath, '..') || str_contains($nameOrPath, "\0")) {
            return '';
        }
        $resolved = FileLoader::path($nameOrPath);
        $baseDir = rtrim(str_replace('\\', '/', Path::base()), '/') . '/';
        $normalized = str_replace('\\', '/', $resolved);
        if (!str_ends_with($normalized, '.twig') || !str_starts_with($normalized, $baseDir)) {
            return '';
        }
        $merged = array_merge($context, $data);
        unset($merged['_parent']);
        return FileLoader::capture($nameOrPath, $merged);
    }
    public function extendLayout(array $context, string $layout, array $data = [], ?string $content = null): string
    {
        $merged = array_merge($context, $data);
        unset($merged['_parent']);
        ob_start();
        if (function_exists('extend_layout')) {
            extend_layout($layout, $merged, $content);
        }
        return (string)ob_get_clean();
    }
    public function trans(string $key, array $replace = [], ?string $locale = null): string
    {
        return function_exists('__') ? __($key, $replace, $locale) : $key;
    }
    public function transChoice(string $key, int|float $number, array $replace = [], ?string $locale = null): string
    {
        return function_exists('trans_choice') ? trans_choice($key, $number, $replace, $locale) : (string)$number;
    }
    public function localized(mixed $value, ?string $locale = null): string
    {
        return function_exists('localized_value') ? localized_value(is_scalar($value) || is_array($value) ? $value : '', $locale) : (is_scalar($value) ? (string)$value : '');
    }
    public function formatDate(mixed $date, string $fallback = ''): string
    {
        $raw = is_scalar($date) ? (string)$date : '';
        return $raw === '' ? $fallback : (function_exists('format_localized_date') ? format_localized_date($raw) : substr($raw, 0, 10));
    }
    public function formatLocalizedDate(mixed $dateTime, ?string $locale = null): string
    {
        $raw = is_scalar($dateTime) ? (string)$dateTime : '';
        return function_exists('format_localized_date') ? format_localized_date($raw, $locale) : $raw;
    }
    public function formatDateRole(mixed $dateTime, string $role = 'date_time', ?string $locale = null, ?string $timezone = null, ?array $options = null): string
    {
        return function_exists('format_date_role') ? format_date_role($dateTime, $role, $locale, $timezone, $options) : (string)$dateTime;
    }
    public function formatDateSemantic(mixed $dateTime, string $role = 'date_time', ?string $locale = null, ?string $timezone = null, ?array $options = null): string
    {
        return function_exists('format_date_semantic') ? format_date_semantic($dateTime, $role, $locale, $timezone, $options) : (string)$dateTime;
    }
    public function route(string $name, array $params = [], ?string $locale = null): string
    {
        return function_exists('route') ? route($name, $params, $locale) : '/' . ltrim($name, '/');
    }
    public function routePath(string $name, array $params = [], ?string $locale = null): string
    {
        return function_exists('route_path') ? route_path($name, $params, $locale) : '/' . ltrim($name, '/');
    }
    public function threadUrl(object|array|int|null $thread = null, array $queryParams = [], ?string $anchor = null, ?string $locale = null): string
    {
        return $thread === null ? '#' : (function_exists('thread_url') ? thread_url($thread, $queryParams, $anchor, $locale) : '#');
    }
    public function siteUrl(string $path = ''): string
    {
        return function_exists('site_url') ? site_url($path) : '/' . ltrim($path, '/');
    }
    public function adminUrl(string $path = ''): string
    {
        return function_exists('admin_url') ? admin_url($path) : '/' . $this->adminPrefix() . '/' . ltrim($path, '/');
    }
    public function adminPrefix(): string
    {
        return function_exists('admin_prefix') ? admin_prefix() : 'admin';
    }
    public function endpointUrl(string $key, array $params = []): string
    {
        return function_exists('endpoint_url') ? endpoint_url($key, $params) : '/' . ltrim($key, '/');
    }
    public function endpointResolve(string $key, array $params = []): string
    {
        return function_exists('endpoint_resolve') ? endpoint_resolve($key, $params) : '/' . ltrim($key, '/');
    }
    public function serviceEndpoint(string $key, array $params = [], ?int $tenantId = null): string
    {
        return function_exists('service_endpoint') ? service_endpoint($key, $params, $tenantId) : $key;
    }
    public function universal(string $key, array $replace = []): mixed
    {
        return function_exists('universal') ? universal($key, $replace) : $key;
    }
    public function asset(string $path): string
    {
        return function_exists('asset') ? asset($path) : '/' . ltrim($path, '/');
    }
    public function assetIntegrity(string $path): string
    {
        return function_exists('asset_integrity') ? asset_integrity($path) : '';
    }
    public function themeAsset(string $path, ?string $theme = null): string
    {
        return function_exists('theme_asset') ? theme_asset($path, $theme) : '/' . ltrim($path, '/');
    }
    public function themeAssetIntegrity(string $path, ?string $theme = null): string
    {
        return function_exists('theme_asset_integrity') ? theme_asset_integrity($path, $theme) : '';
    }
    public function csrfToken(): string
    {
        return function_exists('csrf_token') ? (string)csrf_token() : '';
    }
    public function csrfField(): string
    {
        return function_exists('csrf_field') ? (string)csrf_field() : '';
    }
    public function confirmationDataset(string $endpoint, string $method = 'POST'): string
    {
        return function_exists('confirmation_dataset') ? confirmation_dataset($endpoint, $method) : '';
    }
    public function cspNonce(): string
    {
        return function_exists('csp_nonce') ? csp_nonce() : '';
    }
    public function svgIcon(string $name, string $class = '', array $attributes = []): string
    {
        return function_exists('svg_icon') ? svg_icon($name, $class, $attributes) : '';
    }
    public function svgSprite(): string
    {
        return function_exists('svg_sprite') ? svg_sprite() : '';
    }
    public function faIcon(?string $icon, string $default = 'fa-folder'): string
    {
        return function_exists('normalize_fa_icon') ? normalize_fa_icon($icon, $default) : ($icon !== null && $icon !== '' ? $icon : $default);
    }
    public function isFaIcon(?string $icon): bool
    {
        return function_exists('is_fa_icon') ? is_fa_icon($icon) : true;
    }
    public function pluginActive(string $pluginId): bool
    {
        return function_exists('extension_active') ? extension_active($pluginId) : false;
    }
    public function pluginUrl(string $pluginName, string $routeName, array $params = []): ?string
    {
        return function_exists('plugin_url') ? plugin_url($pluginName, $routeName, $params) : null;
    }
    public function pluginLink(string $pluginName, string $routeName, string $label, array $attributes = [], array $params = []): string
    {
        return function_exists('plugin_link') ? plugin_link($pluginName, $routeName, $label, $attributes, $params) : '';
    }
    public function statusCard(array $props = [], ?bool $minimal = null): string
    {
        return function_exists('render_status_card') ? render_status_card($props, $minimal) : '';
    }
    public function statCard(string $title, string|int $value, string $icon, string $trend = '', string $trendType = 'up', string $valueColorClass = 'text-white'): string
    {
        return function_exists('render_stat_card') ? render_stat_card($title, $value, $icon, $trend, $trendType, $valueColorClass) : '';
    }
    public function renderFormInput(array $props = []): string
    {
        return function_exists('render_form_input') ? render_form_input($props) : '';
    }
    public function renderFormTextarea(array $props = []): string
    {
        return function_exists('render_form_textarea') ? render_form_textarea($props) : '';
    }
    public function renderFormCheckbox(array $props = []): string
    {
        return function_exists('render_form_checkbox') ? render_form_checkbox($props) : '';
    }
    public function renderFormRadio(array $props = []): string
    {
        return function_exists('render_form_radio') ? render_form_radio($props) : '';
    }
    public function renderFormSelect(array $props = []): string
    {
        return function_exists('render_form_select') ? render_form_select($props) : '';
    }
    public function renderAdminField(string $type, string $name, array $options = []): string
    {
        return function_exists('render_admin_field') ? render_admin_field($type, $name, $options) : '';
    }
    public function renderBlogCoverPlaceholder(int|string $id = 0, string $title = '', string $size = 'normal'): string
    {
        return function_exists('render_blog_cover_placeholder') ? render_blog_cover_placeholder($id, $title, $size) : '';
    }
    public function socialLinks(): array
    {
        return function_exists('social_links') ? social_links() : [];
    }
    public function renderSocialLinks(string $variant = 'footer'): string
    {
        return function_exists('render_social_links') ? render_social_links($variant) : '';
    }
    public function headerConfig(?string $key = null, mixed $default = null): mixed
    {
        return function_exists('header_config') ? header_config($key, $default) : $default;
    }
    public function footerConfig(): mixed
    {
        return function_exists('footer_config') ? footer_config() : null;
    }
    public function currentUserId(): ?int
    {
        return function_exists('current_user_id') ? current_user_id() : null;
    }
    public function isLoggedIn(): bool
    {
        return function_exists('is_logged_in') ? is_logged_in() : false;
    }
    public function currentUserAvatar(?int $userId = null): string
    {
        return function_exists('current_user_avatar') ? current_user_avatar($userId) : '';
    }
    public function unreadNotificationsCount(?int $userId = null): int
    {
        return function_exists('unread_notifications_count') ? unread_notifications_count($userId) : 0;
    }
    public function currentUserHasCapability(mixed $capability, ?int $userId = null): bool
    {
        return function_exists('current_user_has_capability') ? current_user_has_capability($capability, $userId) : false;
    }
    public function currentLocale(): string
    {
        return function_exists('current_locale') ? current_locale() : 'tr';
    }
    public function currentLanguage(): array
    {
        return function_exists('current_language') ? current_language() : [];
    }
    public function supportedLanguages(?string $currentLocale = null, ?string $currentRouteName = null, array $routeParams = []): array
    {
        return function_exists('supported_languages') ? supported_languages($currentLocale, $currentRouteName, $routeParams) : [];
    }
    public function supportedLocales(): array
    {
        return function_exists('supported_locales') ? supported_locales() : ['tr', 'en'];
    }
    public function languageSwitchUrl(string $code, ?string $currentQuery = null): string
    {
        return function_exists('language_switch_url') ? language_switch_url($code, $currentQuery) : '#';
    }
}
