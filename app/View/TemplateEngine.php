<?php

declare(strict_types=1);

namespace App\View;

use App\Adapters\Template\TwigTemplateAdapter;
use App\Core\View\ViewResolver;

class TemplateEngine
{
    private ThemeManager $themeManager;
    private ViewResolver $viewResolver;
    private TwigTemplateAdapter $twig;
    private array $layoutPathCache = [];
    private array $themeContextCache = [];
    private static array $sharedData = [];

    public static function share(string|array $key, mixed $value = null): void
    {
        if (is_array($key)) {
            self::$sharedData = array_merge(self::$sharedData, $key);
        } else {
            self::$sharedData[$key] = $value;
        }
    }

    public static function getShared(?string $key = null, mixed $default = null): mixed
    {
        if ($key === null) {
            return self::$sharedData;
        }
        return self::$sharedData[$key] ?? $default;
    }

    public static function clearShared(): void
    {
        self::$sharedData = [];
    }

    public function __construct(
        ?ThemeManager $themeManager = null,
        ?ViewResolver $viewResolver = null,
        ?TwigTemplateAdapter $twig = null,
        private readonly ?\App\Modules\Experience\Application\Service\ThemeDefaultsService $themeDefaultsService = null
    )
    {
        $this->themeManager = $themeManager ?? new ThemeManager();
        $this->viewResolver = $viewResolver ?? new ViewResolver();
        $this->twig = $twig ?? new TwigTemplateAdapter(debug: false, sandboxed: true);
    }

    public function getThemeManager(): ThemeManager
    {
        return $this->themeManager;
    }

    public function getTwig(): TwigTemplateAdapter
    {
        return $this->twig;
    }

    public function render(string $view, array $data = [], ?string $layout = null): string
    {
        $data = array_merge(self::$sharedData, $data);
        $data['_theme'] = $data['_theme'] ?? $this->resolveThemeContextData();

        if ($this->viewResolver->isPluginView($view)) {
            $viewPath = $this->viewResolver->resolve($view, $this->themeManager);
        } else {
            $viewPath = $this->themeManager->resolveTemplate($view);
        }

        if ($view !== 'errors/content-missing' && (str_starts_with($view, 'errors/') || str_starts_with($view, 'admin/errors/'))) {
            $layout = null;
        }

        $data['_has_layout'] = ($layout !== null);
        $data['themeManager'] = $data['themeManager'] ?? $this->themeManager;

        $content = $this->renderPath($viewPath, $data);
        $content = TemplateModificationEngine::getInstance()->apply($view, (string)$content);

        if (is_string($content) && str_contains($content, '[')) {
            $content = ShortcodeEngine::parse($content);
        }

        if ($layout !== null) {
            $layoutName = ltrim($layout, '/');
            if (!str_starts_with($layoutName, 'layouts/')) {
                $layoutName = "layouts/{$layoutName}";
            }

            $cacheKey = $this->themeManager->getActiveTheme() . ':' . $layoutName;
            $layoutPath = $this->layoutPathCache[$cacheKey] ??= $this->themeManager->resolveTemplate($layoutName);
            if (file_exists($layoutPath)) {
                \App\View\LayoutContext::push($content);
                try {
                    $content = $this->renderPath($layoutPath, array_merge($data, ['content' => $content]));
                    $content = TemplateModificationEngine::getInstance()->apply($layoutName, (string)$content);
                } finally {
                    \App\View\LayoutContext::pop();
                }
            }
        }

        $finalHtml = self::filterInactivePlugins((string)$content);
        return (string)\App\Events\Hook::applyFilters('template.rendered.html', $finalHtml);
    }

    private function resolveThemeContextData(): array
    {
        $themeContext = $this->themeManager->getContext();
        $cacheKey = implode(':', [
            $themeContext->theme->slug,
            $themeContext->locale,
            $themeContext->rightToLeft ? '1' : '0',
            $themeContext->tenantId,
            $themeContext->preview ? '1' : '0',
        ]);
        if (isset($this->themeContextCache[$cacheKey])) {
            return $this->themeContextCache[$cacheKey];
        }

        $tokenResolver = new \App\View\Theme\ThemeTokenResolver($this->themeManager);
        $tokens = $tokenResolver->resolve($themeContext->theme->slug);
        $settingsSchema = new \App\View\Theme\ThemeSettingsSchema($this->themeManager);
        $settings = $settingsSchema->defaults($themeContext->theme->slug);
        if ($this->themeDefaultsService !== null) {
            $storedSettings = $this->themeDefaultsService->getDefaults(
                $themeContext->theme->slug,
                $themeContext->tenantId
            );
            $knownSettings = array_intersect_key($storedSettings, (array)($settingsSchema->schema($themeContext->theme->slug)['properties'] ?? []));
            $settings = array_replace($settings, $knownSettings);
        }

        return $this->themeContextCache[$cacheKey] = [
            'slug' => $themeContext->theme->slug,
            'locale' => $themeContext->locale,
            'rtl' => $themeContext->rightToLeft,
            'preview' => $themeContext->preview,
            'tokens' => $tokens,
            'cssVariables' => $tokenResolver->cssVariables($tokens),
            'settings' => $settings,
        ];
    }

    private function renderPath(string $path, array $data): string
    {
        if (!is_file($path)) {
            $fallback = $this->themeManager->resolveTemplate('errors/content-missing');
            if ($fallback !== $path && is_file($fallback)) {
                return $this->renderPath($fallback, array_merge($data, ['missingTemplate' => $path]));
            }
            return '';
        }
        if (str_ends_with($path, '.twig')) {
            return $this->twig->renderFile($path, $data, $this->themeManager->getTemplateSearchPaths());
        }
        ob_start();
        \App\Core\FileLoader::include($path, $data);
        return (string)ob_get_clean();
    }

    public static function filterInactivePlugins(string $html): string
    {
        if (!str_contains($html, 'data-plugin')) {
            return $html;
        }

        $filtered = (string)preg_replace_callback('/<([a-zA-Z0-9]+)\b([^>]*\bdata-plugin(?:-link)?=[\'"]([a-zA-Z0-9_-]+)[\'"][^>]*)>(.*?)<\/\1>/is', function ($matches) {
            $plugin = (string)$matches[3];
            if (!extension_active($plugin)) {
                return '';
            }
            return $matches[0];
        }, $html);

        return (string)preg_replace_callback('/<([a-zA-Z0-9]+)\b([^>]*\bdata-plugin(?:-link)?=[\'"]([a-zA-Z0-9_-]+)[\'"][^>]*)\/?>/is', function ($matches) {
            $plugin = (string)$matches[3];
            if (!extension_active($plugin)) {
                return '';
            }
            return $matches[0];
        }, $filtered);
    }
}
