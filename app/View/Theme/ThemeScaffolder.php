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

        foreach (['templates/errors', 'templates/partials', 'templates/components', 'assets/css'] as $directory) {
            $path = $basePath . DIRECTORY_SEPARATOR . $directory;
            if (!mkdir($path, 0755, true) && !is_dir($path)) {
                throw new RuntimeException(__('theme.v5.scaffold_write_failed', ['path' => $path]));
            }
        }

        $manifest = $this->manifest($slug, $name);
        $this->writeJson($basePath . '/extension.json', $manifest);
        $this->writeJson($basePath . '/tokens.json', $this->tokens());
        $this->writeJson($basePath . '/theme.settings.schema.json', $this->settingsSchema());
        $this->write($basePath . '/templates/errors/content-missing.twig', $this->sampleTemplate());
        $this->write($basePath . '/templates/components/alert.twig', $this->sampleComponentTemplate($slug));
        $this->write($basePath . '/assets/css/theme.css', $this->sampleStylesheet());

        return $basePath;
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
        return [
            'id' => 'theme_' . $slug,
            'name' => $name,
            'type' => 'theme',
            'version' => '1.0.0',
            'contractVersion' => '4.0',
            'author' => $name,
            'description' => $name,
            'activation' => ['mode' => 'opt_in', 'mutable' => true],
            'dependencies' => ['required' => [ThemeManifest::BASE_ID], 'optional' => [], 'conflicts' => []],
            'requires' => ['framework' => '^2.0', 'php' => '>=8.3', 'extensions' => [], 'packages' => []],
            'autoload' => ['psr-4' => []],
            'resources' => [
                'config' => null,
                'routes' => [],
                'translations' => [],
                'views' => [['path' => 'templates', 'namespace' => 'theme.' . $slug, 'registration' => 'declarative']],
                'assets' => [['handle' => 'theme.' . $slug, 'path' => 'assets/css/theme.css', 'type' => 'style', 'scope' => 'forum', 'registration' => 'declarative']],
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
            'capabilities' => ['views', 'assets'],
            'theme' => [
                'apiVersion' => ThemeManifest::API_VERSION,
                'slug' => $slug,
                'parent' => ThemeManifest::BASE_ID,
                'engine' => ThemeManifest::ENGINE,
                'templates' => 'templates',
                'assets' => 'assets',
                'tokens' => 'tokens.json',
                'settingsSchema' => 'theme.settings.schema.json',
                'supports' => ['responsive', 'rtl', 'custom-colors'],
                'regions' => ['header', 'before-content', 'after-content', 'footer'],
                'defaults' => ['mode' => 'dark', 'density' => 'comfortable'],
            ],
        ];
    }

    private function tokens(): array
    {
        return [
            'color' => [
                'background' => '#0f172a',
                'surface' => '#111827',
                'primary' => '#6366f1',
                'text' => '#f8fafc',
                'textMuted' => '#94a3b8',
            ],
            'font' => ['body' => 'system-ui', 'heading' => 'system-ui', 'scale' => '1'],
            'space' => ['density' => '1'],
            'radius' => ['card' => '0.75rem', 'control' => '0.5rem'],
        ];
    }

    private function settingsSchema(): array
    {
        return [
            '$schema' => 'https://json-schema.org/draft/2020-12/schema',
            'type' => 'object',
            'additionalProperties' => false,
            'properties' => [
                'accent' => ['type' => 'string', 'pattern' => '^(?:#[0-9a-fA-F]{6}|crimson|emerald|indigo|amber|cyan)$', 'default' => '#6366f1'],
                'density' => ['type' => 'string', 'enum' => ['compact', 'comfortable', 'spacious'], 'default' => 'comfortable'],
                'animations' => ['type' => 'boolean', 'default' => true],
            ],
        ];
    }

    private function sampleTemplate(): string
    {
        return "<section class=\"theme-missing-content\" role=\"status\">{{ trans('errors.not_found') }}</section>\n";
    }

    private function sampleStylesheet(): string
    {
        return ":root {\n    --theme-color-background: #0f172a;\n    --theme-color-surface: #111827;\n    --theme-color-primary: #6366f1;\n    --theme-color-text: #f8fafc;\n}\n";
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
