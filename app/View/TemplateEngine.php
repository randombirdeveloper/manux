<?php

declare(strict_types=1);

namespace App\View;

class TemplateEngine
{
    private ThemeManager $themeManager;

    public function __construct(?ThemeManager $themeManager = null)
    {
        $this->themeManager = $themeManager ?? new ThemeManager();
    }

    public function render(string $view, array $data = [], ?string $layout = null): string
    {
        $viewPath = $this->themeManager->resolveTemplate($view);

        extract($data, EXTR_SKIP);

        ob_start();
        if (file_exists($viewPath)) {
            require $viewPath;
        } else {
            echo "<div class='error'>" . __('error.not_found') . "</div>";
        }
        $content = ob_get_clean();

        // Shortcode parsing
        $content = ShortcodeEngine::parse((string)$content);

        if ($layout !== null) {
            $layoutPath = $this->themeManager->resolveTemplate("layouts/{$layout}");
            if (file_exists($layoutPath)) {
                ob_start();
                require $layoutPath;
                return ob_get_clean();
            }
        }

        return $content;
    }
}
