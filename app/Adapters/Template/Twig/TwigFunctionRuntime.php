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
        extend_layout($layout, $merged, $content);
        return (string)ob_get_clean();
    }
    public function trans(string $key, array $replace = [], ?string $locale = null): string
    {
        return __($key, $replace, $locale);
    }
    public function transChoice(string $key, int|float $number, array $replace = [], ?string $locale = null): string
    {
        return trans_choice($key, $number, $replace, $locale);
    }
    public function localized(mixed $value, ?string $locale = null): string
    {
        return localized_value(is_scalar($value) || is_array($value) ? $value : '', $locale);
    }
    public function formatDate(mixed $date, string $fallback = ''): string
    {
        $raw = is_scalar($date) ? (string)$date : '';
        return $raw === '' ? $fallback : format_localized_date($raw);
    }
    public function formatLocalizedDate(mixed $dateTime, ?string $locale = null): string
    {
        return format_localized_date(is_scalar($dateTime) ? (string)$dateTime : '', $locale);
    }
    public function formatDateRole(mixed $dateTime, string $role = 'date_time', ?string $locale = null, ?string $timezone = null, ?array $options = null): string
    {
        return format_date_role($dateTime, $role, $locale, $timezone, $options);
    }
    public function formatDateSemantic(mixed $dateTime, string $role = 'date_time', ?string $locale = null, ?string $timezone = null, ?array $options = null): string
    {
        return format_date_semantic($dateTime, $role, $locale, $timezone, $options);
    }
    public function route(string $name, array $params = [], ?string $locale = null): string
    {
        return route($name, $params, $locale);
    }
    public function hasRoute(string $name): bool
    {
        return has_route($name);
    }
    public function routePath(string $name, array $params = [], ?string $locale = null): string
    {
        return route_path($name, $params, $locale);
    }
    public function threadUrl(object|array|int|null $thread = null, array $queryParams = [], ?string $anchor = null, ?string $locale = null): string
    {
        return $thread === null ? '#' : thread_url($thread, $queryParams, $anchor, $locale);
    }
    public function siteUrl(string $path = ''): string
    {
        return site_url($path);
    }
    public function adminUrl(string $path = ''): string
    {
        return admin_url($path);
    }
    public function adminPrefix(): string
    {
        return admin_prefix();
    }
    public function endpointUrl(string $key, array $params = []): string
    {
        return endpoint_url($key, $params);
    }
    public function endpointResolve(string $key, array $params = []): string
    {
        return endpoint_resolve($key, $params);
    }
    public function serviceEndpoint(string $key, array $params = [], ?int $tenantId = null): string
    {
        return service_endpoint($key, $params, $tenantId);
    }
    public function universal(string $key, array $replace = []): mixed
    {
        return universal($key, $replace);
    }
    public function asset(string $path): string
    {
        return asset($path);
    }
    public function assetIntegrity(string $path): string
    {
        return asset_integrity($path);
    }
    public function themeAsset(string $path, ?string $theme = null): string
    {
        return theme_asset($path, $theme);
    }
    public function themeAssetIntegrity(string $path, ?string $theme = null): string
    {
        return theme_asset_integrity($path, $theme);
    }
    public function csrfToken(): string
    {
        return csrf_token();
    }
    public function csrfField(): string
    {
        return csrf_field();
    }
    public function confirmationDataset(string $endpoint, string $method = 'POST'): string
    {
        return confirmation_dataset($endpoint, $method);
    }
    public function cspNonce(): string
    {
        return csp_nonce();
    }
    public function svgIcon(string $name, string $class = '', array $attributes = []): string
    {
        return svg_icon($name, $class, $attributes);
    }
    public function svgSprite(): string
    {
        return svg_sprite();
    }
    public function faIcon(?string $icon, string $default = 'fa-folder'): string
    {
        return normalize_fa_icon($icon, $default);
    }
    public function isFaIcon(?string $icon): bool
    {
        return is_fa_icon($icon);
    }
    public function pluginActive(string $pluginId): bool
    {
        return extension_active($pluginId);
    }
    public function pluginUrl(string $pluginName, string $routeName, array $params = []): ?string
    {
        return plugin_url($pluginName, $routeName, $params);
    }
    public function pluginLink(string $pluginName, string $routeName, string $label, array $attributes = [], array $params = []): string
    {
        return plugin_link($pluginName, $routeName, $label, $attributes, $params);
    }
    public function statusCard(array $props = [], ?bool $minimal = null): string
    {
        return render_status_card($props, $minimal);
    }
    public function statCard(string $title, string|int $value, string $icon, string $trend = '', string $trendType = 'up', string $valueColorClass = 'text-white'): string
    {
        return render_stat_card($title, $value, $icon, $trend, $trendType, $valueColorClass);
    }
    public function renderFormInput(array $props = []): string
    {
        return render_form_input($props);
    }
    public function renderFormTextarea(array $props = []): string
    {
        return render_form_textarea($props);
    }
    public function renderFormCheckbox(array $props = []): string
    {
        return render_form_checkbox($props);
    }
    public function renderFormRadio(array $props = []): string
    {
        return render_form_radio($props);
    }
    public function renderFormSelect(array $props = []): string
    {
        return render_form_select($props);
    }
    public function renderAdminField(string $type, string $name, array $options = []): string
    {
        return render_admin_field($type, $name, $options);
    }
    public function renderBlogCoverPlaceholder(int|string $id = 0, string $title = '', string $size = 'normal'): string
    {
        return render_blog_cover_placeholder($id, $title, $size);
    }
    public function socialLinks(): array
    {
        return social_links();
    }
    public function renderSocialLinks(string $variant = 'footer'): string
    {
        return render_social_links($variant);
    }
    public function headerConfig(?string $key = null, mixed $default = null): mixed
    {
        return header_config($key, $default);
    }
    public function footerConfig(): mixed
    {
        return footer_config();
    }
    public function currentUserId(): ?int
    {
        return current_user_id();
    }
    public function isLoggedIn(): bool
    {
        return is_logged_in();
    }
    public function currentUserAvatar(?int $userId = null): string
    {
        return current_user_avatar($userId);
    }
    public function unreadNotificationsCount(?int $userId = null): int
    {
        return unread_notifications_count($userId);
    }
    public function currentUserHasCapability(mixed $capability, ?int $userId = null): bool
    {
        return current_user_has_capability($capability, $userId);
    }
    public function currentLocale(): string
    {
        return current_locale();
    }
    public function currentLanguage(): array
    {
        return current_language();
    }
    public function supportedLanguages(?string $currentLocale = null, ?string $currentRouteName = null, array $routeParams = []): array
    {
        return supported_languages($currentLocale, $currentRouteName, $routeParams);
    }
    public function supportedLocales(): array
    {
        return supported_locales();
    }
    public function languageSwitchUrl(string $code, ?string $currentQuery = null): string
    {
        return language_switch_url($code, $currentQuery);
    }
}
