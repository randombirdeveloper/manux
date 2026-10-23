<?php

declare(strict_types=1);

namespace App\Adapters\Template\Twig;

use App\Core\Container;
use App\Database\Connection;
use PDO;
use Twig\Sandbox\SecurityNotAllowedMethodError;
use Twig\Sandbox\SecurityNotAllowedPropertyError;
use Twig\Sandbox\SecurityPolicy;
use Twig\Sandbox\SecurityPolicyInterface;

final class ThemeSecurityPolicy implements SecurityPolicyInterface
{
    private SecurityPolicy $innerPolicy;

    public function __construct()
    {
        $this->innerPolicy = new SecurityPolicy(
            [
                'if', 'for', 'set', 'block', 'extends', 'include', 'embed',
                'macro', 'import', 'from', 'apply', 'with', 'autoescape', 'do', 'use',
                'verbatim', ' flush', 'deprecated', 'continue', 'break',
            ],
            [
                'raw', 'escape', 'e', 'default', 'length', 'join', 'date', 'number_format',
                'upper', 'lower', 'capitalize', 'title', 'trim', 'replace', 'slice',
                'first', 'last', 'keys', 'merge', 'sort', 'reverse', 'batch', 'column',
                'filter', 'map', 'reduce', 'split', 'striptags', 'nl2br', 'url_encode',
                'json_encode', 'json_decode', 'abs', 'round', 'ceil', 'floor', 'md5',
                'format', 'localized', 'localized_value', 'format_date',
                'format_localized_date', 'format_date_role', 'format_date_semantic',
                'fa_icon', 'normalize_fa_icon', 'trans', '__', 'sanitize',
            ],
            [],
            [],
            [
                'component', 'render_component', 'load_component',
                'slot', 'render_slot', 'hook', 'render_plugin_hook',
                'partial', 'render_partial', 'load_partial', 'theme_partial', 'file_include',
                'content', 'load_content', 'render_content', 'layout_content',
                'section', 'render_section', 'load_section',
                'has_section', 'has_content', 'extend_layout',
                'safe_html', 'MANUX_TOPICS',
                'trans', '__', 't', 'trans_choice',
                'localized', 'localized_value',
                'format_date', 'format_localized_date', 'format_date_role', 'format_date_semantic',
                'route', 'route_path', 'thread_url', 'site_url', 'url',
                'admin_url', 'admin_prefix', 'admin_dir', 'endpoint_url', 'endpoint_resolve', 'service_endpoint', 'universal',
                'asset', 'asset_integrity', 'theme_asset', 'theme_asset_integrity',
                'csrf_token', 'csrf_field', 'confirmation_dataset', 'csp_nonce',
                'svg_icon', 'svg_sprite', 'fa_icon', 'normalize_fa_icon', 'is_fa_icon',
                'plugin_active', 'extension_active', 'plugin_url', 'plugin_link',
                'theme_token', 'theme_setting',
                'status_card', 'render_status_card', 'renderStatusCard', 'render_empty_state',
                'stat_card', 'render_stat_card', 'renderStatCard',
                'render_form_input', 'render_form_textarea', 'render_form_checkbox',
                'render_form_radio', 'render_form_select', 'render_admin_field', 'admin_field',
                'render_blog_cover_placeholder', 'social_links', 'render_social_links',
                'header_config', 'footer_config',
                'current_user_id', 'is_logged_in', 'current_user_avatar',
                'unread_notifications_count', 'current_user_has_capability',
                'current_locale', 'current_language', 'supported_languages',
                'supported_locales', 'language_switch_url',
                'avatar_url', 'cover_url', 'footer_url', 'user_slug',
                'avatar_initials', 'avatar_palette_index',
                'normalize_title', 'safe_text',
                'profile_gradient_presets', 'profile_gradient_css',
                'avatar_presets_by_gender', 'avatar_presets_all', 'banner_splash_presets',
                'badge_make', 'breadcrumb_render', 'form_builder', 'sidebar_builder',
                'mybb_header_builder', 'render_rich_editor',
                'style_loader', 'enqueue_style', 'enqueue_script', 'load_default_styles',
                'render_styles', 'render_scripts', 'render_navigation_manifest',
                'sanitize', 'e', 'json_decode', 'md5', 'ceil', 'floor', 'strtotime', 'time',
                'http_build_query', 'str_starts_with', 'str_ends_with', 'str_contains',
                'in_array', 'is_array', 'is_string', 'is_numeric', 'is_object', 'preg_match', 'preg_replace',
                'shared_get', 'request_get', 'server_get', 'session_get', 'cookie_get', 'config',
                'substr', 'mb_substr', 'str_replace', 'sprintf', 'explode', 'implode', 'count',
                'intval', 'floatval', 'strval', 'boolval', 'rawurlencode', 'urlencode', 'urldecode',
                'ucfirst', 'strtolower', 'mb_strtolower', 'strtoupper', 'mb_strtoupper',
                'trim', 'ltrim', 'rtrim', 'strip_tags', 'htmlspecialchars_decode', 'parse_url',
                'number_format', 'array_key_exists', 'array_slice', 'array_keys', 'array_values',
                'array_unique', 'array_filter', 'array_merge', 'array_set',
                'json_encode', 'escape', 'htmlspecialchars', 'round', 'abs', 'strlen', 'mb_strlen',
                'nl2br', 'array_flip', 'method_exists', 'property_exists', 'array_chunk',
                'array_column', 'array_reverse', 'array_search', 'basename', 'is_null',
                'is_bool', 'is_int', 'is_scalar', 'preg_split', 'array_diff_key', 'str_repeat',
                'uniqid', 'dirname', 'ucwords', 'random_bytes', 'bin2hex', 'substr_count',
                'is_callable', 'html_entity_decode', 'path_app', 'path_public', 'path_themes',
                'file_exists', 'is_file', 'hash', 'formatTurkishInitials',
                'parent', 'block', 'attribute', 'range', 'min', 'max', 'cycle', 'random', 'date', 'include',
            ],
            [
                'defined', 'empty', 'even', 'odd', 'iterable', 'null',
                'same as', 'divisible by',
            ]
        );
    }

    public function checkSecurity($tags, $filters, $functions, array $tests = []): void
    {
        $this->innerPolicy->checkSecurity($tags, $filters, $functions, $tests);
    }

    public function checkMethodAllowed($obj, $method): void
    {
        $methodName = (string)$method;
        $lowerMethod = strtolower($methodName);
        if (
            $obj instanceof PDO
            || $obj instanceof Connection
            || $obj instanceof Container
            || (str_starts_with($methodName, '__') && $lowerMethod !== '__tostring')
            || in_array($lowerMethod, ['query', 'exec', 'prepare', 'execute', 'delete', 'drop', 'truncate', 'save', 'update', 'insert', 'destroy', 'getpdo', 'getconnection'], true)
        ) {
            $class = $obj::class;
            throw new SecurityNotAllowedMethodError(
                sprintf('Calling "%s" method on a "%s" object is not allowed.', $methodName, $class),
                $class,
                $methodName
            );
        }
    }

    public function checkPropertyAllowed($obj, $property): void
    {
        $propName = (string)$property;
        if (
            $obj instanceof PDO
            || $obj instanceof Connection
            || $obj instanceof Container
            || str_starts_with($propName, '__')
        ) {
            $class = $obj::class;
            throw new SecurityNotAllowedPropertyError(
                sprintf('Calling "%s" property on a "%s" object is not allowed.', $propName, $class),
                $class,
                $propName
            );
        }
    }
}
