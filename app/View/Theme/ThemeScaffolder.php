<?php

declare(strict_types=1);

namespace App\View\Theme;

use App\Core\Path;
use RuntimeException;

final class ThemeScaffolder
{
    public function __construct(private readonly ?string $themesPath = null)
    {
    }

    public function scaffold(string $slug, string $name): string
    {
        $basePath = rtrim($this->themesPath ?? Path::themes(), '/\\') . DIRECTORY_SEPARATOR . $slug;
        if (is_dir($basePath)) {
            throw new RuntimeException(__('theme.v5.scaffold_exists', ['path' => $basePath]));
        }

        $directories = [
            'templates/errors',
            'templates/partials',
            'templates/components',
            'assets/css',
            'resources/lang/en',
            'resources/lang/tr',
            'resources/lang/de',
        ];
        foreach ($directories as $directory) {
            $path = $basePath . DIRECTORY_SEPARATOR . $directory;
            if (!mkdir($path, 0755, true) && !is_dir($path)) {
                throw new RuntimeException(__('theme.v5.scaffold_write_failed', ['path' => $path]));
            }
        }

        $manifest = $this->manifest($slug, $name);
        $this->writeJson($basePath . '/extension.json', $manifest);
        $this->writeJson($basePath . '/tokens.json', $this->tokens());
        $this->writeJson($basePath . '/theme.settings.schema.json', $this->settingsSchema());
        $this->writeJson($basePath . '/header.schema.json', $this->headerSchema());
        $this->writeJson($basePath . '/postbit.schema.json', $this->postbitSchema());
        $this->writeJson($basePath . '/resources/lang/en/theme_' . $slug . '.json', $this->sampleTranslations($name, 'en'));
        $this->writeJson($basePath . '/resources/lang/tr/theme_' . $slug . '.json', $this->sampleTranslations($name, 'tr'));
        $this->writeJson($basePath . '/resources/lang/de/theme_' . $slug . '.json', $this->sampleTranslations($name, 'de'));
        $this->write($basePath . '/templates/errors/content-missing.twig', $this->sampleTemplate());
        $this->write($basePath . '/templates/components/alert.twig', $this->sampleComponentTemplate($slug));
        $this->write($basePath . '/assets/css/tokens.css', $this->sampleTokensStylesheet());
        $this->write($basePath . '/assets/css/layout.css', $this->sampleLayoutStylesheet());
        $this->write($basePath . '/assets/css/components.css', $this->sampleComponentsStylesheet());
        $this->write($basePath . '/assets/css/theme.css', $this->sampleStylesheet());

        return $basePath;
    }

    private function sampleTranslations(string $name, string $locale): array
    {
        $suffix = match ($locale) {
            'tr' => ' Teması',
            'de' => ' Thema',
            default => ' Theme',
        };
        return [
            'name' => $name,
            'description' => $name . $suffix,
            'badge' => strtoupper($name) . ' 5.0',
        ];
    }

    private function sampleComponentTemplate(string $slug): string
    {
        return "<div class=\"card status-card status-card--{{ props.variant ?? (props.type ?? 'info') }}\" role=\"status\" data-theme=\"{$slug}\">\n"
            . "    {% if props.title is defined and props.title != '' %}<h4 class=\"status-card__title\">{{ props.title }}</h4>{% endif %}\n"
            . "    {% if props.message is defined and props.message != '' %}<div class=\"status-card__message\">{{ props.message }}</div>{% endif %}\n"
            . "</div>\n";
    }

    private function manifest(string $slug, string $name): array
    {
        $normalizedSlug = str_replace('-', '_', $slug);
        return [
            'id' => 'theme_' . $normalizedSlug,
            'name' => $name,
            'type' => 'theme',
            'version' => '5.0.0',
            'contractVersion' => '4.0',
            'author' => $name,
            'description' => $name,
            'activation' => ['mode' => 'opt_in', 'mutable' => true],
            'dependencies' => ['required' => $slug === ThemeManifest::BASE_SLUG ? [] : [ThemeManifest::BASE_ID], 'optional' => [], 'conflicts' => []],
            'requires' => ['framework' => '^2.0', 'php' => '>=8.3', 'extensions' => [], 'packages' => []],
            'autoload' => ['psr-4' => []],
            'resources' => [
                'config' => null,
                'routes' => [],
                'translations' => [
                    ['locale' => 'en', 'group' => 'theme_' . $slug, 'path' => 'resources/lang/en/theme_' . $slug . '.json'],
                    ['locale' => 'tr', 'group' => 'theme_' . $slug, 'path' => 'resources/lang/tr/theme_' . $slug . '.json'],
                    ['locale' => 'de', 'group' => 'theme_' . $slug, 'path' => 'resources/lang/de/theme_' . $slug . '.json'],
                ],
                'views' => [['path' => 'templates', 'namespace' => 'theme_' . $slug, 'registration' => 'declarative']],
                'assets' => [
                    ['handle' => 'theme.' . $slug . '.tokens', 'path' => 'assets/css/tokens.css', 'type' => 'style', 'scope' => 'forum', 'dependencies' => ['theme_core_css']],
                    ['handle' => 'theme.' . $slug . '.layout', 'path' => 'assets/css/layout.css', 'type' => 'style', 'scope' => 'forum', 'dependencies' => ['theme.' . $slug . '.tokens']],
                    ['handle' => 'theme.' . $slug . '.components', 'path' => 'assets/css/components.css', 'type' => 'style', 'scope' => 'forum', 'dependencies' => ['theme.' . $slug . '.layout']],
                    ['handle' => 'theme.' . $slug, 'path' => 'assets/css/theme.css', 'type' => 'style', 'scope' => 'forum', 'dependencies' => ['theme.' . $slug . '.components']],
                ],
            ],
            'contributions' => [
                'commands' => [],
                'middlewares' => [],
                'listeners' => [],
                'permissions' => [],
                'menus' => [],
                'schedules' => [],
                'slots' => [],
                'healthChecks' => [],
                'seo' => [],
                'sitemaps' => [],
            ],
            'capabilities' => ['views', 'assets', 'translations'],
            'theme' => [
                'apiVersion' => ThemeManifest::API_VERSION,
                'slug' => $slug,
                'parent' => $slug === ThemeManifest::BASE_SLUG ? null : ThemeManifest::BASE_ID,
                'engine' => ThemeManifest::ENGINE,
                'templates' => 'templates',
                'assets' => 'assets',
                'tokens' => 'tokens.json',
                'settingsSchema' => 'theme.settings.schema.json',
                'supports' => [
                    'page-builder', 'dark-mode', 'rtl', 'custom-colors', 'postbit-orientation', 'header-schemas',
                    'sidebar-layout', 'responsive', 'split-workspace', 'instant-preview', 'bento-strip', 'quick-preview-drawer',
                ],
                'regions' => [
                    'header', 'sidebar-left', 'sidebar-right', 'sidebar',
                    'before-content', 'content', 'after-content', 'footer',
                ],
                'defaults' => [
                    'mode' => 'dark', 'accent' => 'indigo', 'density' => 'comfortable', 'fontScale' => 'md',
                    'view_mode' => 'list', 'workspace_split' => 'split', 'show_space_rail' => true,
                    'show_bento_strip' => true, 'show_preview_drawer' => true, 'animations' => true,
                ],
            ],
        ];
    }

    private function tokens(): array
    {
        return [
            'color' => [
                'background' => '#0f172a', 'surface' => '#111827', 'surfaceElevated' => '#1e293b',
                'surface_elevated' => '#1e293b', 'border' => '#1f2937', 'primary' => '#6366f1',
                'primaryHover' => '#4f46e5', 'secondary' => '#10b981', 'accent' => '#6366f1',
                'text' => '#f8fafc', 'textMuted' => '#94a3b8', 'muted' => '#94a3b8',
                'success' => '#10b981', 'warning' => '#f59e0b', 'danger' => '#f43f5e',
            ],
            'font' => [
                'body' => 'Inter, system-ui, sans-serif',
                'heading' => 'Space Grotesk, Inter, system-ui, sans-serif',
                'mono' => 'JetBrains Mono, monospace',
                'scale' => '1',
            ],
            'space' => ['xs' => '0.25rem', 'sm' => '0.5rem', 'md' => '0.875rem', 'lg' => '1.25rem', 'xl' => '1.75rem', 'density' => '1'],
            'radius' => ['sm' => '6px', 'md' => '10px', 'lg' => '14px', 'card' => '10px', 'control' => '6px'],
        ];
    }

    private function settingsSchema(): array
    {
        return [
            '$schema' => 'https://json-schema.org/draft/2020-12/schema',
            'type' => 'object',
            'additionalProperties' => false,
            'properties' => [
                'mode' => ['type' => 'string', 'enum' => ['dark', 'light', 'midnight', 'ocean'], 'default' => 'dark'],
                'accent' => ['type' => 'string', 'pattern' => '^(?:#[0-9a-fA-F]{6}|crimson|emerald|indigo|amber|cyan|blue|sky|violet|teal|slate)$', 'default' => 'indigo'],
                'density' => ['type' => 'string', 'enum' => ['compact', 'comfortable', 'spacious'], 'default' => 'comfortable'],
                'fontScale' => ['type' => 'number', 'minimum' => 0.85, 'maximum' => 1.25, 'default' => 1.0],
                'view_mode' => ['type' => 'string', 'enum' => ['list', 'split', 'compact', 'table', 'cards'], 'default' => 'list'],
                'workspace_split' => ['type' => 'boolean', 'default' => true],
                'show_space_rail' => ['type' => 'boolean', 'default' => true],
                'show_bento_strip' => ['type' => 'boolean', 'default' => true],
                'show_preview_drawer' => ['type' => 'boolean', 'default' => true],
                'animations' => ['type' => 'boolean', 'default' => true],
            ],
        ];
    }

    private function headerSchema(): array
    {
        return [
            '$schema' => 'http://json-schema.org/draft-07/schema#',
            'title' => 'HeaderConfig',
            'type' => 'object',
            'properties' => [
                'header_type' => ['type' => 'string', 'enum' => ['classic', 'compact', 'mega-menu', 'minimal'], 'default' => 'compact'],
                'logo' => ['type' => 'object', 'properties' => ['type' => ['type' => 'string', 'enum' => ['image', 'text'], 'default' => 'text'], 'src' => ['type' => 'string', 'default' => ''], 'alt_key' => ['type' => 'string', 'default' => 'components.navbar.brand'], 'text_key' => ['type' => 'string', 'default' => 'components.navbar.brand']], 'required' => ['type']],
                'primary_nav' => ['type' => 'array', 'items' => ['type' => 'object']],
                'utility_bar' => ['type' => 'object', 'properties' => ['language_selector' => ['type' => 'boolean', 'default' => true], 'theme_toggle' => ['type' => 'boolean', 'default' => true], 'notifications' => ['type' => 'boolean', 'default' => true], 'account_menu' => ['type' => 'boolean', 'default' => true]]],
                'search_in_header' => ['type' => 'boolean', 'default' => true],
                'sticky_behavior' => ['type' => 'string', 'enum' => ['none', 'sticky', 'shrink-on-scroll'], 'default' => 'sticky'],
            ],
            'required' => ['header_type', 'logo', 'primary_nav', 'utility_bar'],
        ];
    }

    private function postbitSchema(): array
    {
        return [
            '$schema' => 'http://json-schema.org/draft-07/schema#',
            'title' => 'PostbitConfig',
            'type' => 'object',
            'properties' => [
                'orientation' => ['type' => 'string', 'enum' => ['horizontal', 'vertical'], 'default' => 'vertical'],
                'user_override_allowed' => ['type' => 'boolean', 'default' => true],
                'visible_user_fields' => [
                    'type' => 'object',
                    'properties' => [
                        'avatar' => ['type' => 'boolean', 'default' => true],
                        'username' => ['type' => 'boolean', 'default' => true],
                        'badge' => ['type' => 'boolean', 'default' => true],
                        'custom_title' => ['type' => 'boolean', 'default' => true],
                        'posts_count' => ['type' => 'boolean', 'default' => true],
                        'join_date' => ['type' => 'boolean', 'default' => true],
                        'reputation' => ['type' => 'boolean', 'default' => true],
                        'online_status' => ['type' => 'boolean', 'default' => true],
                    ],
                ],
                'visible_actions' => [
                    'type' => 'object',
                    'properties' => [
                        'quote' => ['type' => 'boolean', 'default' => true],
                        'reply' => ['type' => 'boolean', 'default' => true],
                        'edit' => ['type' => 'boolean', 'default' => true],
                        'delete' => ['type' => 'boolean', 'default' => true],
                        'report' => ['type' => 'boolean', 'default' => true],
                        'reactions' => ['type' => 'boolean', 'default' => true],
                    ],
                ],
                'signature_visible' => ['type' => 'boolean', 'default' => true],
            ],
            'required' => ['orientation', 'user_override_allowed', 'visible_user_fields', 'visible_actions'],
        ];
    }

    private function sampleTemplate(): string
    {
        return "<section class=\"theme-missing-content\" role=\"status\">{{ trans('errors.not_found') }}</section>\n";
    }

    private function sampleTokensStylesheet(): string
    {
        return ":root {\n    --theme-color-background: #0f172a;\n    --theme-color-surface: #111827;\n    --theme-color-primary: #6366f1;\n    --theme-color-text: #f8fafc;\n}\n";
    }

    private function sampleLayoutStylesheet(): string
    {
        return ".site-container {\n    max-width: 1480px;\n}\n";
    }

    private function sampleComponentsStylesheet(): string
    {
        return ".panel,\n.card {\n    background-color: var(--theme-color-surface);\n}\n";
    }

    private function sampleStylesheet(): string
    {
        return "@import url('./tokens.css');\n@import url('./layout.css');\n@import url('./components.css');\n";
    }

    private function writeJson(string $path, array $data): void
    {
        $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        if (!is_string($json)) {
            throw new RuntimeException(__('theme.v5.scaffold_encode_failed'));
        }
        $this->write($path, $json . PHP_EOL);
    }

    private function write(string $path, string $content): void
    {
        if (file_put_contents($path, $content) === false) {
            throw new RuntimeException(__('theme.v5.scaffold_write_failed', ['path' => $path]));
        }
    }
}
