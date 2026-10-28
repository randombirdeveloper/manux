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
    private TwigPhpBridgeRuntime $phpRuntime;

    public function __construct()
    {
        $this->fnRuntime = new TwigFunctionRuntime();
        $this->utilRuntime = new TwigUtilityRuntime();
        $this->phpRuntime = new TwigPhpBridgeRuntime();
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
            'format_date_semantic' => [$this->fnRuntime, 'formatDateSemantic'], 'csrf_field' => [$this->fnRuntime, 'csrfField'],
            'confirmation_dataset' => [$this->fnRuntime, 'confirmationDataset'], 'svg_icon' => [$this->fnRuntime, 'svgIcon'], 'svg_sprite' => [$this->fnRuntime, 'svgSprite'],
            'plugin_link' => [$this->fnRuntime, 'pluginLink'], 'status_card' => [$this->fnRuntime, 'statusCard'], 'render_status_card' => [$this->fnRuntime, 'statusCard'],
            'renderStatusCard' => [$this->fnRuntime, 'statusCard'], 'render_empty_state' => [$this->fnRuntime, 'statusCard'], 'stat_card' => [$this->fnRuntime, 'statCard'],
            'render_stat_card' => [$this->fnRuntime, 'statCard'], 'renderStatCard' => [$this->fnRuntime, 'statCard'],
            'render_form_input' => [$this->fnRuntime, 'renderFormInput'], 'render_form_textarea' => [$this->fnRuntime, 'renderFormTextarea'],
            'render_form_checkbox' => [$this->fnRuntime, 'renderFormCheckbox'], 'render_form_radio' => [$this->fnRuntime, 'renderFormRadio'],
            'render_form_select' => [$this->fnRuntime, 'renderFormSelect'], 'render_admin_field' => [$this->fnRuntime, 'renderAdminField'],
            'admin_field' => [$this->fnRuntime, 'renderAdminField'], 'render_blog_cover_placeholder' => [$this->fnRuntime, 'renderBlogCoverPlaceholder'],
            'render_social_links' => [$this->fnRuntime, 'renderSocialLinks'], 'badge_make' => [$this->utilRuntime, 'badgeMake'],
            'breadcrumb_render' => [$this->utilRuntime, 'breadcrumbRender'], 'sidebar_builder' => [$this->utilRuntime, 'sidebarBuilder'],
            'mybb_header_builder' => [$this->utilRuntime, 'mybbHeaderBuilder'], 'render_rich_editor' => [$this->utilRuntime, 'renderRichEditor'],
            'render_styles' => [$this->utilRuntime, 'renderStyles'], 'render_scripts' => [$this->utilRuntime, 'renderScripts'],
            'render_navigation_manifest' => [$this->utilRuntime, 'renderNavigationManifest'],
        ];
    }

    private function getPlainFunctionMap(): array
    {
        return [
            'has_section' => [$this, 'hasSection'], 'has_content' => [$this, 'hasContent'],
            'trans' => [$this->fnRuntime, 'trans'], '__' => [$this->fnRuntime, 'trans'], 't' => [$this->fnRuntime, 'trans'], 'trans_choice' => [$this->fnRuntime, 'transChoice'],
            'localized' => [$this->fnRuntime, 'localized'], 'localized_value' => [$this->fnRuntime, 'localized'], 'format_date' => [$this->fnRuntime, 'formatDate'],
            'format_localized_date' => [$this->fnRuntime, 'formatLocalizedDate'], 'format_date_role' => [$this->fnRuntime, 'formatDateRole'],
            'route' => [$this->fnRuntime, 'route'], 'route_path' => [$this->fnRuntime, 'routePath'], 'thread_url' => [$this->fnRuntime, 'threadUrl'],
            'site_url' => [$this->fnRuntime, 'siteUrl'], 'url' => [$this->fnRuntime, 'siteUrl'], 'admin_url' => [$this->fnRuntime, 'adminUrl'],
            'admin_prefix' => [$this->fnRuntime, 'adminPrefix'], 'admin_dir' => [$this->fnRuntime, 'adminPrefix'],
            'endpoint_url' => [$this->fnRuntime, 'endpointUrl'], 'endpoint_resolve' => [$this->fnRuntime, 'endpointResolve'],
            'service_endpoint' => [$this->fnRuntime, 'serviceEndpoint'], 'universal' => [$this->fnRuntime, 'universal'], 'asset' => [$this->fnRuntime, 'asset'],
            'asset_integrity' => [$this->fnRuntime, 'assetIntegrity'], 'theme_asset' => [$this->fnRuntime, 'themeAsset'],
            'theme_asset_integrity' => [$this->fnRuntime, 'themeAssetIntegrity'], 'csrf_token' => [$this->fnRuntime, 'csrfToken'],
            'csp_nonce' => [$this->fnRuntime, 'cspNonce'], 'fa_icon' => [$this->fnRuntime, 'faIcon'], 'normalize_fa_icon' => [$this->fnRuntime, 'faIcon'],
            'is_fa_icon' => [$this->fnRuntime, 'isFaIcon'], 'plugin_active' => [$this->fnRuntime, 'pluginActive'], 'extension_active' => [$this->fnRuntime, 'pluginActive'],
            'plugin_url' => [$this->fnRuntime, 'pluginUrl'], 'social_links' => [$this->fnRuntime, 'socialLinks'],
            'header_config' => [$this->fnRuntime, 'headerConfig'], 'footer_config' => [$this->fnRuntime, 'footerConfig'],
            'current_user_id' => [$this->fnRuntime, 'currentUserId'], 'is_logged_in' => [$this->fnRuntime, 'isLoggedIn'],
            'current_user_avatar' => [$this->fnRuntime, 'currentUserAvatar'], 'unread_notifications_count' => [$this->fnRuntime, 'unreadNotificationsCount'],
            'current_user_has_capability' => [$this->fnRuntime, 'currentUserHasCapability'], 'current_locale' => [$this->fnRuntime, 'currentLocale'],
            'current_language' => [$this->fnRuntime, 'currentLanguage'], 'supported_languages' => [$this->fnRuntime, 'supportedLanguages'],
            'supported_locales' => [$this->fnRuntime, 'supportedLocales'], 'language_switch_url' => [$this->fnRuntime, 'languageSwitchUrl'],
            'avatar_url' => [$this->utilRuntime, 'avatarUrl'], 'cover_url' => [$this->utilRuntime, 'coverUrl'], 'footer_url' => [$this->utilRuntime, 'footerUrl'],
            'user_slug' => [$this->utilRuntime, 'userSlug'], 'avatar_initials' => [$this->utilRuntime, 'avatarInitials'],
            'avatar_palette_index' => [$this->utilRuntime, 'avatarPaletteIndex'], 'normalize_title' => [$this->utilRuntime, 'normalizeTitle'],
            'safe_text' => [$this->utilRuntime, 'safeText'], 'profile_gradient_presets' => [$this->utilRuntime, 'profileGradientPresets'],
            'profile_gradient_css' => [$this->utilRuntime, 'profileGradientCss'], 'avatar_presets_by_gender' => [$this->utilRuntime, 'avatarPresetsByGender'],
            'avatar_presets_all' => [$this->utilRuntime, 'avatarPresetsAll'], 'banner_splash_presets' => [$this->utilRuntime, 'bannerSplashPresets'],
            'form_builder' => [$this->utilRuntime, 'formBuilder'], 'style_loader' => [$this->utilRuntime, 'styleLoader'],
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
            'substr' => [$this->phpRuntime, 'substrVal'], 'mb_substr' => [$this->phpRuntime, 'substrVal'],
            'str_replace' => [$this->phpRuntime, 'strReplaceVal'], 'sprintf' => [$this->phpRuntime, 'sprintfVal'],
            'explode' => [$this->phpRuntime, 'explodeVal'], 'implode' => [$this->phpRuntime, 'implodeVal'],
            'count' => [$this->phpRuntime, 'countVal'], 'intval' => [$this->phpRuntime, 'intvalVal'],
            'floatval' => [$this->phpRuntime, 'floatvalVal'], 'strval' => [$this->phpRuntime, 'strvalVal'], 'boolval' => [$this->phpRuntime, 'boolvalVal'],
            'rawurlencode' => [$this->phpRuntime, 'rawurlencodeVal'], 'urlencode' => [$this->phpRuntime, 'urlencodeVal'], 'urldecode' => [$this->phpRuntime, 'urldecodeVal'],
            'ucfirst' => [$this->phpRuntime, 'ucfirstVal'], 'strtolower' => [$this->phpRuntime, 'strtolowerVal'], 'mb_strtolower' => [$this->phpRuntime, 'strtolowerVal'],
            'strtoupper' => [$this->phpRuntime, 'strtoupperVal'], 'mb_strtoupper' => [$this->phpRuntime, 'strtoupperVal'],
            'trim' => [$this->phpRuntime, 'trimVal'], 'ltrim' => [$this->phpRuntime, 'ltrimVal'], 'rtrim' => [$this->phpRuntime, 'rtrimVal'],
            'strip_tags' => [$this->phpRuntime, 'stripTagsVal'], 'htmlspecialchars_decode' => [$this->phpRuntime, 'htmlspecialcharsDecodeVal'],
            'parse_url' => [$this->phpRuntime, 'parseUrlVal'], 'number_format' => [$this->phpRuntime, 'numberFormatVal'],
            'array_key_exists' => [$this->phpRuntime, 'arrayKeyExistsVal'], 'array_slice' => [$this->phpRuntime, 'arraySliceVal'],
            'array_keys' => [$this->phpRuntime, 'arrayKeysVal'], 'array_values' => [$this->phpRuntime, 'arrayValuesVal'],
            'array_unique' => [$this->phpRuntime, 'arrayUniqueVal'], 'array_filter' => [$this->phpRuntime, 'arrayFilterVal'],
            'array_merge' => [$this->phpRuntime, 'arrayMergeVal'], 'array_set' => [$this->phpRuntime, 'arraySetVal'], 'object_set' => [$this->phpRuntime, 'objectSetVal'],
            'json_encode' => [$this->phpRuntime, 'jsonEncodeVal'], 'escape' => [$this->utilRuntime, 'sanitize'],
            'htmlspecialchars' => [$this->utilRuntime, 'sanitize'], 'round' => [$this->phpRuntime, 'roundVal'],
            'abs' => [$this->phpRuntime, 'absVal'], 'strlen' => [$this->phpRuntime, 'strlenVal'],
            'mb_strlen' => [$this->phpRuntime, 'strlenVal'], 'nl2br' => [$this->phpRuntime, 'nl2brVal'],
            'array_flip' => [$this->phpRuntime, 'arrayFlipVal'], 'method_exists' => [$this->phpRuntime, 'methodExistsVal'],
            'property_exists' => [$this->phpRuntime, 'propertyExistsVal'], 'array_chunk' => [$this->phpRuntime, 'arrayChunkVal'],
            'array_column' => [$this->phpRuntime, 'arrayColumnVal'], 'array_reverse' => [$this->phpRuntime, 'arrayReverseVal'],
            'array_search' => [$this->phpRuntime, 'arraySearchVal'], 'basename' => [$this->phpRuntime, 'basenameVal'],
            'is_null' => [$this->phpRuntime, 'isNullVal'], 'is_bool' => [$this->phpRuntime, 'isBoolVal'],
            'is_int' => [$this->phpRuntime, 'isIntVal'], 'is_scalar' => [$this->phpRuntime, 'isScalarVal'],
            'preg_split' => [$this->phpRuntime, 'pregSplitVal'], 'array_diff_key' => [$this->phpRuntime, 'arrayDiffKeyVal'],
            'str_repeat' => [$this->phpRuntime, 'strRepeatVal'], 'uniqid' => [$this->phpRuntime, 'uniqidVal'],
            'dirname' => [$this->phpRuntime, 'dirnameVal'], 'ucwords' => [$this->phpRuntime, 'ucwordsVal'],
            'random_bytes' => [$this->phpRuntime, 'randomBytesVal'], 'bin2hex' => [$this->phpRuntime, 'bin2hexVal'],
            'substr_count' => [$this->phpRuntime, 'substrCountVal'], 'is_callable' => [$this->phpRuntime, 'isCallableVal'],
            'html_entity_decode' => [$this->phpRuntime, 'htmlEntityDecodeVal'], 'path_app' => [$this->phpRuntime, 'pathAppVal'],
            'path_public' => [$this->phpRuntime, 'pathPublicVal'], 'path_themes' => [$this->phpRuntime, 'pathThemesVal'],
            'file_exists' => [$this->phpRuntime, 'fileExistsVal'], 'is_file' => [$this->phpRuntime, 'fileExistsVal'],
            'hash' => [$this->phpRuntime, 'hashVal'],
            'formatTurkishInitials' => [$this->utilRuntime, 'avatarInitials'],
        ];
    }

    public function getFilters(): array
    {
        return [
            new TwigFilter('localized', [$this->fnRuntime, 'localized']),
            new TwigFilter('localized_value', [$this->fnRuntime, 'localized']),
            new TwigFilter('format_date', [$this->fnRuntime, 'formatDate']),
            new TwigFilter('format_localized_date', [$this->fnRuntime, 'formatLocalizedDate']),
            new TwigFilter('format_date_role', [$this->fnRuntime, 'formatDateRole']),
            new TwigFilter('format_date_semantic', [$this->fnRuntime, 'formatDateSemantic'], ['is_safe' => ['html']]),
            new TwigFilter('fa_icon', [$this->fnRuntime, 'faIcon']),
            new TwigFilter('normalize_fa_icon', [$this->fnRuntime, 'faIcon']),
            new TwigFilter('trans', [$this->fnRuntime, 'trans']),
            new TwigFilter('__', [$this->fnRuntime, 'trans']),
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
    public function renderSlot(string $name, array $context = []): string
    {
        return SlotRegistry::render($name, $context);
    }
    public function renderHook(string $name, mixed $args = []): string
    {
        return ThemeHookEngine::getInstance()->renderHook($name, $args);
    }
    public function renderPluginHook(string $name, mixed ...$args): string
    {
        return ThemeHookEngine::getInstance()->renderHook($name, $args);
    }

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

    public function renderContent(mixed $fallback = ''): string
    {
        return LayoutContext::has() ? LayoutContext::get() : $this->renderSafeHtml($fallback);
    }
    public function renderSection(string $name, ?string $default = ''): string
    {
        return LayoutContext::getSection($name, $default ?? '');
    }
    public function hasSection(string $name): bool
    {
        return LayoutContext::hasSection($name);
    }
    public function hasContent(): bool
    {
        return LayoutContext::has();
    }
    public function renderSafeHtml(mixed $value): string
    {
        return $value instanceof SafeHtml ? $value->toHtml() : htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
    }

    public function renderTopics(array $props = []): string
    {
        if (isset($props['limit'])) {
            $props['limit'] = max(1, min(50, (int)$props['limit']));
        }
        return $this->renderComponent('thread-list', $props);
    }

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
