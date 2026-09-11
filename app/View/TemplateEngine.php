<?php

declare(strict_types=1);

namespace App\View;

use App\Plugins\PluginManager;

class TemplateEngine
{
    private ThemeManager $themeManager;

    public function __construct(?ThemeManager $themeManager = null)
    {
        $this->themeManager = $themeManager ?? new ThemeManager();
    }

    public function getThemeManager(): ThemeManager
    {
        return $this->themeManager;
    }

    public function render(string $view, array $data = [], ?string $layout = null): string
    {
        $viewResolver = new \App\Core\View\ViewResolver();
        if ($viewResolver->isPluginView($view)) {
            $viewPath = $viewResolver->resolve($view, $this->themeManager);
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
            ViewRenderer::include($viewPath, $data);
        } else {
            echo "<div class='error'>" . __('errors.not_found') . "</div>";
        }
        $content = ob_get_clean();

        $content = ShortcodeEngine::parse((string)$content);

        if ($layout !== null) {
            $layoutName = ltrim($layout, '/');
            if (!str_starts_with($layoutName, 'layouts/')) {
                $layoutName = "layouts/{$layoutName}";
            }
            $layoutPath = $this->themeManager->resolveTemplate($layoutName);
            if (file_exists($layoutPath)) {
                ob_start();
                ViewRenderer::include($layoutPath, array_merge($data, ['content' => $content]));
                $content = (string)ob_get_clean();
            }
        }

        return self::filterInactivePlugins((string)$content);
    }

    public static function filterInactivePlugins(string $html): string
    {
        if (!str_contains($html, 'data-plugin')) {
            return $html;
        }

        $filtered = (string)preg_replace_callback('/<([a-zA-Z0-9]+)\b([^>]*\bdata-plugin(?:-link)?=[\'"]([a-zA-Z0-9_-]+)[\'"][^>]*)>(.*?)<\/\1>/is', function ($matches) {
            $plugin = (string)$matches[3];
            if (!PluginManager::isPluginAttached($plugin)) {
                return '';
            }
            return $matches[0];
        }, $html);

        return (string)preg_replace_callback('/<([a-zA-Z0-9]+)\b([^>]*\bdata-plugin(?:-link)?=[\'"]([a-zA-Z0-9_-]+)[\'"][^>]*)\/?>/is', function ($matches) {
            $plugin = (string)$matches[3];
            if (!PluginManager::isPluginAttached($plugin)) {
                return '';
            }
            return $matches[0];
        }, $filtered);
    }
}
