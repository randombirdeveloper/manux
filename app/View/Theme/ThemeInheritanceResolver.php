<?php

declare(strict_types=1);

namespace App\View\Theme;

use App\View\ThemeManager;

class ThemeInheritanceResolver
{
    private ThemeManager $themeManager;

    public function __construct(?ThemeManager $themeManager = null)
    {
        $this->themeManager = $themeManager ?? new ThemeManager();
    }

    public function resolveTemplateCascade(string $template, string $activeTheme): string
    {
        $cascade = [];
        $visited = [];
        $current = $activeTheme;

        while ($current !== null && !isset($visited[$current])) {
            $visited[$current] = true;
            $cascade[] = $current;
            $config = $this->themeManager->getThemeConfig($current);
            $parent = $config['parent'] ?? null;
            $current = (is_string($parent) && $parent !== '') ? $parent : null;
        }

        foreach ($cascade as $theme) {
            $path = \App\Core\Path::themes("{$theme}/{$template}.php");
            if (file_exists($path)) {
                return $path;
            }
            $twigPath = \App\Core\Path::themes("{$theme}/{$template}.twig");
            if (file_exists($twigPath)) {
                return $twigPath;
            }
        }

        return \App\Core\Path::app("View/templates/{$template}.php");
    }
}
