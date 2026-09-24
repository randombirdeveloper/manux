<?php

declare(strict_types=1);

namespace App\View;

use App\Core\Features\FeatureRegistry;
use App\Core\View\ViewResolver;

class TemplateEngine
{
    private ThemeManager $themeManager;
    private ViewResolver $viewResolver;
    private array $layoutPathCache = [];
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

    public function __construct(?ThemeManager $themeManager = null, ?ViewResolver $viewResolver = null)
    {
        $this->themeManager = $themeManager ?? new ThemeManager();
        $this->viewResolver = $viewResolver ?? new ViewResolver();
    }

    public function getThemeManager(): ThemeManager
    {
        return $this->themeManager;
    }

    public function render(string $view, array $data = [], ?string $layout = null): string
    {
        $data = array_merge(self::$sharedData, $data);

        if ($this->viewResolver->isPluginView($view)) {
            $viewPath = $this->viewResolver->resolve($view, $this->themeManager);
        } else {
            $viewPath = $this->themeManager->resolveTemplate($view);
        }

        if (str_starts_with($view, 'errors/') || str_starts_with($view, 'admin/errors/')) {
            $layout = null;
        }

        $data['_has_layout'] = ($layout !== null);
        $data['themeManager'] = $data['themeManager'] ?? $this->themeManager;

        ob_start();
        if (file_exists($viewPath)) {
            \App\Core\FileLoader::include($viewPath, $data);
        } else {
            echo "<div class='error'>" . __('errors.not_found') . "</div>";
        }
        $content = ob_get_clean();

        if (is_string($content) && str_contains($content, '[')) {
            $content = ShortcodeEngine::parse($content);
        }

        if ($layout !== null) {
            $layoutName = ltrim($layout, '/');
            if (!str_starts_with($layoutName, 'layouts/')) {
                $layoutName = "layouts/{$layoutName}";
            }

            $layoutPath = $this->layoutPathCache[$layoutName] ??= $this->themeManager->resolveTemplate($layoutName);
            if (file_exists($layoutPath)) {
                ob_start();
                \App\Core\FileLoader::include($layoutPath, array_merge($data, ['content' => $content]));
                $content = (string)ob_get_clean();
            }
        }

        $finalHtml = self::filterInactivePlugins((string)$content);
        return (string)\App\Events\Hook::applyFilters('template.rendered.html', $finalHtml);
    }

    public static function filterInactivePlugins(string $html): string
    {
        if (!str_contains($html, 'data-plugin')) {
            return $html;
        }

        $filtered = (string)preg_replace_callback('/<([a-zA-Z0-9]+)\b([^>]*\bdata-plugin(?:-link)?=[\'"]([a-zA-Z0-9_-]+)[\'"][^>]*)>(.*?)<\/\1>/is', function ($matches) {
            $plugin = (string)$matches[3];
            if (function_exists('plugin_active') ? !plugin_active($plugin) : !FeatureRegistry::getDefaultInstance()->isActive($plugin)) {
                return '';
            }
            return $matches[0];
        }, $html);

        return (string)preg_replace_callback('/<([a-zA-Z0-9]+)\b([^>]*\bdata-plugin(?:-link)?=[\'"]([a-zA-Z0-9_-]+)[\'"][^>]*)\/?>/is', function ($matches) {
            $plugin = (string)$matches[3];
            if (function_exists('plugin_active') ? !plugin_active($plugin) : !FeatureRegistry::getDefaultInstance()->isActive($plugin)) {
                return '';
            }
            return $matches[0];
        }, $filtered);
    }
}
