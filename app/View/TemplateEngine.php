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
                require $layoutPath;
                return (string)ob_get_clean();
            }
        }

        return $content;
    }
}

