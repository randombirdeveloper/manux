<?php

declare(strict_types=1);

namespace App\Adapters\Template\Twig;

use App\Core\Container;
use App\View\Components\ComponentRegistry;
use App\View\LayoutContext;
use App\View\SafeHtml;
use App\View\SlotRegistry;
use App\View\TemplateEngine;
use App\View\Theme\ThemeHookEngine;
use App\View\Theme\ThemeSettingsSchema;
use App\View\Theme\ThemeTokenResolver;
use App\View\ThemeManager;
use Twig\Extension\AbstractExtension;
use Twig\TwigFilter;
use Twig\TwigFunction;

final class ManuxExtension extends AbstractExtension
{
    private TwigFunctionRuntime $fnRuntime;
    private TwigUtilityRuntime $utilRuntime;

    public function __construct()
    {
        $this->fnRuntime = new TwigFunctionRuntime();
        $this->utilRuntime = new TwigUtilityRuntime();
    }

    public function getTokenParsers(): array
    {
        return [
            new LoopControlTokenParser('continue'),
            new LoopControlTokenParser('break'),
        ];
    }

    public function getFunctions(): array
    {
        $html = ['is_safe' => ['html']];
        $ctxHtml = ['needs_context' => true, 'is_safe' => ['html']];
        $ctx = ['needs_context' => true];
        $fns = [
            new TwigFunction('partial', [$this, 'renderPartial'], $ctxHtml),
            new TwigFunction('render_partial', [$this, 'renderPartial'], $ctxHtml),
            new TwigFunction('load_partial', [$this, 'renderPartial'], $ctxHtml),
            new TwigFunction('theme_partial', [$this, 'renderPartial'], $ctxHtml),
            new TwigFunction('file_include', [$this->fnRuntime, 'fileInclude'], $ctxHtml),
            new TwigFunction('extend_layout', [$this->fnRuntime, 'extendLayout'], $ctxHtml),
            new TwigFunction('theme_token', [$this, 'themeToken'], $ctx),
            new TwigFunction('theme_setting', [$this, 'themeSetting'], $ctx),
        ];
        foreach ($this->getHtmlFunctionMap() as $name => $callable) {
            $fns[] = new TwigFunction($name, $callable, $html);
        }
        foreach ($this->getPlainFunctionMap() as $name => $callable) {
            $fns[] = new TwigFunction($name, $callable);
        }
        return $fns;
    }

    private function getHtmlFunctionMap(): array
    {
        return [
            'component' => [$this, 'renderComponent'], 'render_component' => [$this, 'renderComponent'], 'load_component' => [$this, 'renderComponent'],
            'slot' => [$this, 'renderSlot'], 'render_slot' => [$this, 'renderSlot'], 'hook' => [$this, 'renderHook'], 'render_plugin_hook' => [$this, 'renderPluginHook'],
            'content' => [$this, 'renderContent'], 'load_content' => [$this, 'renderContent'], 'render_content' => [$this, 'renderContent'], 'layout_content' => [$this, 'renderContent'],
            'section' => [$this, 'renderSection'], 'render_section' => [$this, 'renderSection'], 'load_section' => [$this, 'renderSection'],
            'safe_html' => [$this, 'renderSafeHtml'], 'MANUX_TOPICS' => [$this, 'renderTopics'],
            'format_date_semantic' => [$this->fnRuntime, 'formatDateSemantic'], 'csrf_field' => [$this, 'csrfField'],
            'confirmation_dataset' => [$this->fnRuntime, 'confirmationDataset'], 'svg_icon' => [$this, 'svgIcon'], 'svg_sprite' => [$this->fnRuntime, 'svgSprite'],
            'plugin_link' => [$this->fnRuntime, 'pluginLink'], 'status_card' => [$this, 'statusCard'], 'render_status_card' => [$this, 'statusCard'],
            'renderStatusCard' => [$this, 'statusCard'], 'render_empty_state' => [$this, 'statusCard'], 'stat_card' => [$this->fnRuntime, 'statCard'],
            'render_stat_card' => [$this->fnRuntime, 'statCard'], 'renderStatCard' => [$this->fnRuntime, 'statCard'],
            'render_form_input' => [$this->fnRuntime, 'renderFormInput'], 'render_form_textarea' => [$this->fnRuntime, 'renderFormTextarea'],
            'render_form_checkbox' => [$this->fnRuntime, 'renderFormCheckbox'], 'render_form_radio' => [$this->fnRuntime, 'renderFormRadio'],
            'render_form_select' => [$this->fnRuntime, 'renderFormSelect'], 'render_admin_field' => [$this->fnRuntime, 'renderAdminField'],
            'admin_field' => [$this->fnRuntime, 'renderAdminField'], 'render_blog_cover_placeholder' => [$this->fnRuntime, 'renderBlogCoverPlaceholder'],
            'render_social_links' => [$this->fnRuntime, 'renderSocialLinks'], 'badge_make' => [$this->fnRuntime, 'badgeMake'],
            'breadcrumb_render' => [$this->fnRuntime, 'breadcrumbRender'], 'sidebar_builder' => [$this->fnRuntime, 'sidebarBuilder'],
            'mybb_header_builder' => [$this->fnRuntime, 'mybbHeaderBuilder'], 'render_rich_editor' => [$this->fnRuntime, 'renderRichEditor'],
            'render_styles' => [$this->utilRuntime, 'renderStyles'], 'render_scripts' => [$this->utilRuntime, 'renderScripts'],
            'render_navigation_manifest' => [$this->utilRuntime, 'renderNavigationManifest'],
        ];
    }

    private function getPlainFunctionMap(): array
    {
        return [
            'has_section' => [$this, 'hasSection'], 'has_content' => [$this, 'hasContent'],
            'trans' => [$this, 'trans'], '__' => [$this, 'trans'], 't' => [$this, 'trans'], 'trans_choice' => [$this->fnRuntime, 'transChoice'],
            'localized' => [$this, 'localized'], 'localized_value' => [$this, 'localized'], 'format_date' => [$this, 'formatDate'],
            'format_localized_date' => [$this->fnRuntime, 'formatLocalizedDate'], 'format_date_role' => [$this->fnRuntime, 'formatDateRole'],
            'route' => [$this, 'route'], 'route_path' => [$this->fnRuntime, 'routePath'], 'thread_url' => [$this->fnRuntime, 'threadUrl'],
            'site_url' => [$this->fnRuntime, 'siteUrl'], 'url' => [$this->fnRuntime, 'siteUrl'], 'admin_url' => [$this->fnRuntime, 'adminUrl'],
            'admin_prefix' => [$this->fnRuntime, 'adminPrefix'], 'admin_dir' => [$this->fnRuntime, 'adminPrefix'],
            'endpoint_url' => [$this, 'endpointUrl'], 'endpoint_resolve' => [$this, 'endpointResolve'],
            'service_endpoint' => [$this, 'serviceEndpoint'], 'universal' => [$this, 'universal'], 'asset' => [$this, 'asset'],
            'asset_integrity' => [$this->fnRuntime, 'assetIntegrity'], 'theme_asset' => [$this, 'themeAsset'],
            'theme_asset_integrity' => [$this->fnRuntime, 'themeAssetIntegrity'], 'csrf_token' => [$this, 'csrfToken'],
            'csp_nonce' => [$this->fnRuntime, 'cspNonce'], 'fa_icon' => [$this, 'faIcon'], 'normalize_fa_icon' => [$this, 'faIcon'],
            'is_fa_icon' => [$this->fnRuntime, 'isFaIcon'], 'plugin_active' => [$this, 'pluginActive'], 'extension_active' => [$this, 'pluginActive'],
            'plugin_url' => [$this->fnRuntime, 'pluginUrl'], 'social_links' => [$this->fnRuntime, 'socialLinks'],
            'header_config' => [$this->fnRuntime, 'headerConfig'], 'footer_config' => [$this->fnRuntime, 'footerConfig'],
            'current_user_id' => [$this->fnRuntime, 'currentUserId'], 'is_logged_in' => [$this->fnRuntime, 'isLoggedIn'],
            'current_user_avatar' => [$this->fnRuntime, 'currentUserAvatar'], 'unread_notifications_count' => [$this->fnRuntime, 'unreadNotificationsCount'],
            'current_user_has_capability' => [$this->fnRuntime, 'currentUserHasCapability'], 'current_locale' => [$this->fnRuntime, 'currentLocale'],
            'current_language' => [$this->fnRuntime, 'currentLanguage'], 'supported_languages' => [$this->fnRuntime, 'supportedLanguages'],
            'supported_locales' => [$this->fnRuntime, 'supportedLocales'], 'language_switch_url' => [$this->fnRuntime, 'languageSwitchUrl'],
            'avatar_url' => [$this->fnRuntime, 'avatarUrl'], 'cover_url' => [$this->fnRuntime, 'coverUrl'], 'footer_url' => [$this->fnRuntime, 'footerUrl'],
            'user_slug' => [$this->fnRuntime, 'userSlug'], 'avatar_initials' => [$this->fnRuntime, 'avatarInitials'],
            'avatar_palette_index' => [$this->fnRuntime, 'avatarPaletteIndex'], 'normalize_title' => [$this->fnRuntime, 'normalizeTitle'],
            'safe_text' => [$this->fnRuntime, 'safeText'], 'profile_gradient_presets' => [$this->fnRuntime, 'profileGradientPresets'],
            'profile_gradient_css' => [$this->fnRuntime, 'profileGradientCss'], 'avatar_presets_by_gender' => [$this->fnRuntime, 'avatarPresetsByGender'],
            'avatar_presets_all' => [$this->fnRuntime, 'avatarPresetsAll'], 'banner_splash_presets' => [$this->fnRuntime, 'bannerSplashPresets'],
            'form_builder' => [$this->fnRuntime, 'formBuilder'], 'style_loader' => [$this->utilRuntime, 'styleLoader'],
            'enqueue_style' => [$this->utilRuntime, 'enqueueStyle'], 'enqueue_script' => [$this->utilRuntime, 'enqueueScript'],
            'load_default_styles' => [$this->utilRuntime, 'loadDefaultStyles'], 'sanitize' => [$this->utilRuntime, 'sanitize'], 'e' => [$this->utilRuntime, 'sanitize'],
            'json_decode' => [$this->utilRuntime, 'jsonDecode'], 'md5' => [$this->utilRuntime, 'md5Hash'], 'ceil' => [$this->utilRuntime, 'ceilVal'],
            'floor' => [$this->utilRuntime, 'floorVal'], 'strtotime' => [$this->utilRuntime, 'strtotimeVal'], 'time' => [$this->utilRuntime, 'timeVal'], 'date' => [$this->utilRuntime, 'dateVal'],
            'http_build_query' => [$this->utilRuntime, 'httpBuildQuery'], 'str_starts_with' => [$this->utilRuntime, 'strStartsWith'],
            'str_ends_with' => [$this->utilRuntime, 'strEndsWith'], 'str_contains' => [$this->utilRuntime, 'strContains'],
            'in_array' => [$this->utilRuntime, 'inArrayVal'], 'is_array' => [$this->utilRuntime, 'isArrayVal'],
            'is_string' => [$this->utilRuntime, 'isStringVal'], 'is_numeric' => [$this->utilRuntime, 'isNumericVal'], 'is_object' => [$this->utilRuntime, 'isObjectVal'],
            'preg_match' => [$this->utilRuntime, 'pregMatch'], 'preg_replace' => [$this->utilRuntime, 'pregReplace'],
            'config' => [$this->utilRuntime, 'configGet'], 'shared_get' => [$this->utilRuntime, 'sharedGet'],
            'session_get' => [$this->utilRuntime, 'sessionGet'], 'request_get' => [$this->utilRuntime, 'requestGet'],
            'cookie_get' => [$this->utilRuntime, 'cookieGet'], 'server_get' => [$this->utilRuntime, 'serverGet'],
            'substr' => [$this->utilRuntime, 'substrVal'], 'mb_substr' => [$this->utilRuntime, 'substrVal'],
            'str_replace' => [$this->utilRuntime, 'strReplaceVal'], 'sprintf' => [$this->utilRuntime, 'sprintfVal'],
            'explode' => [$this->utilRuntime, 'explodeVal'], 'implode' => [$this->utilRuntime, 'implodeVal'],
            'count' => [$this->utilRuntime, 'countVal'], 'intval' => [$this->utilRuntime, 'intvalVal'],
            'floatval' => [$this->utilRuntime, 'floatvalVal'], 'strval' => [$this->utilRuntime, 'strvalVal'], 'boolval' => [$this->utilRuntime, 'boolvalVal'],
            'rawurlencode' => [$this->utilRuntime, 'rawurlencodeVal'], 'urlencode' => [$this->utilRuntime, 'urlencodeVal'], 'urldecode' => [$this->utilRuntime, 'urldecodeVal'],
            'ucfirst' => [$this->utilRuntime, 'ucfirstVal'], 'strtolower' => [$this->utilRuntime, 'strtolowerVal'], 'mb_strtolower' => [$this->utilRuntime, 'strtolowerVal'],
            'strtoupper' => [$this->utilRuntime, 'strtoupperVal'], 'mb_strtoupper' => [$this->utilRuntime, 'strtoupperVal'],
            'trim' => [$this->utilRuntime, 'trimVal'], 'ltrim' => [$this->utilRuntime, 'ltrimVal'], 'rtrim' => [$this->utilRuntime, 'rtrimVal'],
            'strip_tags' => [$this->utilRuntime, 'stripTagsVal'], 'htmlspecialchars_decode' => [$this->utilRuntime, 'htmlspecialcharsDecodeVal'],
            'parse_url' => [$this->utilRuntime, 'parseUrlVal'], 'number_format' => [$this->utilRuntime, 'numberFormatVal'],
            'array_key_exists' => [$this->utilRuntime, 'arrayKeyExistsVal'], 'array_slice' => [$this->utilRuntime, 'arraySliceVal'],
            'array_keys' => [$this->utilRuntime, 'arrayKeysVal'], 'array_values' => [$this->utilRuntime, 'arrayValuesVal'],
            'array_unique' => [$this->utilRuntime, 'arrayUniqueVal'], 'array_filter' => [$this->utilRuntime, 'arrayFilterVal'],
            'array_merge' => [$this->utilRuntime, 'arrayMergeVal'], 'array_set' => [$this->utilRuntime, 'arraySetVal'], 'object_set' => [$this->utilRuntime, 'objectSetVal'],
            'json_encode' => [$this->utilRuntime, 'jsonEncodeVal'], 'escape' => [$this->utilRuntime, 'sanitize'],
            'htmlspecialchars' => [$this->utilRuntime, 'sanitize'], 'round' => [$this->utilRuntime, 'roundVal'],
            'abs' => [$this->utilRuntime, 'absVal'], 'strlen' => [$this->utilRuntime, 'strlenVal'],
            'mb_strlen' => [$this->utilRuntime, 'strlenVal'], 'nl2br' => [$this->utilRuntime, 'nl2brVal'],
            'array_flip' => [$this->utilRuntime, 'arrayFlipVal'], 'method_exists' => [$this->utilRuntime, 'methodExistsVal'],
            'property_exists' => [$this->utilRuntime, 'propertyExistsVal'], 'array_chunk' => [$this->utilRuntime, 'arrayChunkVal'],
            'array_column' => [$this->utilRuntime, 'arrayColumnVal'], 'array_reverse' => [$this->utilRuntime, 'arrayReverseVal'],
            'array_search' => [$this->utilRuntime, 'arraySearchVal'], 'basename' => [$this->utilRuntime, 'basenameVal'],
            'is_null' => [$this->utilRuntime, 'isNullVal'], 'is_bool' => [$this->utilRuntime, 'isBoolVal'],
            'is_int' => [$this->utilRuntime, 'isIntVal'], 'is_scalar' => [$this->utilRuntime, 'isScalarVal'],
            'preg_split' => [$this->utilRuntime, 'pregSplitVal'], 'array_diff_key' => [$this->utilRuntime, 'arrayDiffKeyVal'],
            'str_repeat' => [$this->utilRuntime, 'strRepeatVal'], 'uniqid' => [$this->utilRuntime, 'uniqidVal'],
            'dirname' => [$this->utilRuntime, 'dirnameVal'], 'ucwords' => [$this->utilRuntime, 'ucwordsVal'],
            'random_bytes' => [$this->utilRuntime, 'randomBytesVal'], 'bin2hex' => [$this->utilRuntime, 'bin2hexVal'],
            'substr_count' => [$this->utilRuntime, 'substrCountVal'], 'is_callable' => [$this->utilRuntime, 'isCallableVal'],
            'html_entity_decode' => [$this->utilRuntime, 'htmlEntityDecodeVal'], 'path_app' => [$this->utilRuntime, 'pathAppVal'],
            'path_public' => [$this->utilRuntime, 'pathPublicVal'], 'path_themes' => [$this->utilRuntime, 'pathThemesVal'],
            'file_exists' => [$this->utilRuntime, 'fileExistsVal'], 'is_file' => [$this->utilRuntime, 'fileExistsVal'],
            'hash' => [$this->utilRuntime, 'hashVal'], 'object_set' => [$this->utilRuntime, 'objectSetVal'],
            'formatTurkishInitials' => [$this->fnRuntime, 'avatarInitials'],
        ];
    }

    public function getFilters(): array
    {
        return [
            new TwigFilter('localized', [$this, 'localized']),
            new TwigFilter('localized_value', [$this, 'localized']),
            new TwigFilter('format_date', [$this, 'formatDate']),
            new TwigFilter('format_localized_date', [$this->fnRuntime, 'formatLocalizedDate']),
            new TwigFilter('format_date_role', [$this->fnRuntime, 'formatDateRole']),
            new TwigFilter('format_date_semantic', [$this->fnRuntime, 'formatDateSemantic'], ['is_safe' => ['html']]),
            new TwigFilter('fa_icon', [$this, 'faIcon']),
            new TwigFilter('normalize_fa_icon', [$this, 'faIcon']),
            new TwigFilter('trans', [$this, 'trans']),
            new TwigFilter('__', [$this, 'trans']),
            new TwigFilter('sanitize', [$this->utilRuntime, 'sanitize']),
            new TwigFilter('json_decode', [$this->utilRuntime, 'jsonDecode']),
            new TwigFilter('ceil', [$this->utilRuntime, 'ceilVal']),
            new TwigFilter('floor', [$this->utilRuntime, 'floorVal']),
            new TwigFilter('md5', [$this->utilRuntime, 'md5Hash']),
        ];
    }

    public function renderComponent(string $name, array $props = [], array $slots = []): string
    {
        if (function_exists('render_component')) {
            return render_component($name, $props, $slots);
        }
        $registry = ComponentRegistry::getInstance();
        $normalized = $registry->has($name) ? $name : str_replace('_', '-', $name);
        return $registry->render($normalized, $props, $slots);
    }

    public function renderSlot(string $name, array $context = []): string { return SlotRegistry::render($name, $context); }
    public function renderHook(string $name, mixed $args = []): string { return ThemeHookEngine::getInstance()->renderHook($name, $args); }
    public function renderPluginHook(string $name, mixed ...$args): string { return ThemeHookEngine::getInstance()->renderHook($name, $args); }

    public function renderPartial(array $context, string $name, array $data = []): string
    {
        $merged = array_merge($context, $data);
        unset($merged['_parent']);
        if (function_exists('render_partial')) {
            return render_partial($name, $merged);
        }
        $container = Container::getInstance();
        $engine = $container !== null && $container->has(TemplateEngine::class) ? $container->get(TemplateEngine::class) : new TemplateEngine();
        $cleanName = ltrim($name, '/');
        $target = str_starts_with($cleanName, 'partials/') ? $cleanName : "partials/{$cleanName}";
        if (!is_file($engine->getThemeManager()->resolveTemplate($target)) && is_file($engine->getThemeManager()->resolveTemplate($cleanName))) {
            $target = $cleanName;
        }
        return $engine->render($target, $merged, null);
    }

    public function renderContent(mixed $fallback = ''): string { return LayoutContext::has() ? LayoutContext::get() : $this->renderSafeHtml($fallback); }
    public function renderSection(string $name, ?string $default = ''): string { return LayoutContext::getSection($name, $default ?? ''); }
    public function hasSection(string $name): bool { return LayoutContext::hasSection($name); }
    public function hasContent(): bool { return LayoutContext::has(); }
    public function renderSafeHtml(mixed $value): string { return $value instanceof SafeHtml ? $value->toHtml() : htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8'); }

    public function renderTopics(array $props = []): string
    {
        if (isset($props['limit'])) {
            $props['limit'] = max(1, min(50, (int)$props['limit']));
        }
        return $this->renderComponent('thread-list', $props);
    }

    public function trans(string $key, array $replace = [], ?string $locale = null): string { return function_exists('__') ? __($key, $replace, $locale) : $key; }
    public function localized(mixed $value, ?string $locale = null): string { return function_exists('localized_value') ? localized_value(is_scalar($value) || is_array($value) ? $value : '', $locale) : (is_scalar($value) ? (string)$value : ''); }

    public function formatDate(mixed $date, string $fallback = ''): string
    {
        $raw = is_scalar($date) ? (string)$date : '';
        return $raw === '' ? $fallback : (function_exists('format_localized_date') ? format_localized_date($raw) : substr($raw, 0, 10));
    }

    public function route(string $name, array $params = [], ?string $locale = null): string { return function_exists('route') ? route($name, $params, $locale) : '/' . ltrim($name, '/'); }
    public function endpointUrl(string $key, array $params = []): string { return function_exists('endpoint_url') ? endpoint_url($key, $params) : '/' . ltrim($key, '/'); }
    public function endpointResolve(string $key, array $params = []): string { return function_exists('endpoint_resolve') ? endpoint_resolve($key, $params) : '/' . ltrim($key, '/'); }
    public function serviceEndpoint(string $key, array $params = [], ?int $tenantId = null): string { return function_exists('service_endpoint') ? service_endpoint($key, $params, $tenantId) : $key; }
    public function universal(string $key, array $replace = []): mixed { return function_exists('universal') ? universal($key, $replace) : $key; }
    public function asset(string $path): string { return function_exists('asset') ? asset($path) : '/' . ltrim($path, '/'); }
    public function themeAsset(string $path, ?string $theme = null): string { return function_exists('theme_asset') ? theme_asset($path, $theme) : '/' . ltrim($path, '/'); }
    public function csrfToken(): string { return function_exists('csrf_token') ? (string)csrf_token() : ''; }
    public function csrfField(): string { return function_exists('csrf_field') ? (string)csrf_field() : ''; }
    public function svgIcon(string $name, string $class = '', array $attributes = []): string { return function_exists('svg_icon') ? svg_icon($name, $class, $attributes) : ''; }
    public function faIcon(?string $icon, string $default = 'fa-folder'): string { return function_exists('normalize_fa_icon') ? normalize_fa_icon($icon, $default) : ($icon !== null && $icon !== '' ? $icon : $default); }
    public function pluginActive(string $pluginId): bool { return function_exists('extension_active') ? extension_active($pluginId) : false; }
    public function statusCard(array $props = [], ?bool $minimal = null): string { return function_exists('render_status_card') ? render_status_card($props, $minimal) : ''; }

    public function themeToken(array $context, string $path, mixed $default = null): mixed
    {
        $tokens = $context['_theme']['tokens'] ?? null;
        if (!is_array($tokens)) {
            $themeManager = ($context['themeManager'] ?? null) instanceof ThemeManager ? $context['themeManager'] : ((Container::getInstance()?->has(ThemeManager::class) ?? false) ? Container::getInstance()->get(ThemeManager::class) : new ThemeManager());
            $tokens = (new ThemeTokenResolver($themeManager))->resolve($themeManager->getActiveTheme());
        }
        $cursor = $tokens;
        foreach (explode('.', trim($path, '.')) as $segment) {
            if (!is_array($cursor) || !array_key_exists($segment, $cursor)) {
                return $default;
            }
            $cursor = $cursor[$segment];
        }
        return $cursor;
    }

    public function themeSetting(array $context, string $key, mixed $default = null): mixed
    {
        $settings = $context['_theme']['settings'] ?? null;
        if (is_array($settings)) {
            return $settings[$key] ?? $default;
        }
        $themeManager = ($context['themeManager'] ?? null) instanceof ThemeManager ? $context['themeManager'] : ((Container::getInstance()?->has(ThemeManager::class) ?? false) ? Container::getInstance()->get(ThemeManager::class) : new ThemeManager());
        $defaults = (new ThemeSettingsSchema($themeManager))->defaults($themeManager->getActiveTheme());
        return $defaults[$key] ?? $default;
    }
}
