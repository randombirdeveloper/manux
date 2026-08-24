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
        $config = $this->themeManager->getThemeConfig($activeTheme);
        $parentTheme = $config['parent'] ?? 'default';

        $cascade = [$activeTheme];
        if ($parentTheme !== $activeTheme) {
            $cascade[] = $parentTheme;
        }
        if (!in_array('default', $cascade, true)) {
            $cascade[] = 'default';
        }

        foreach ($cascade as $theme) {
            $path = __DIR__ . "/../../../themes/{$theme}/{$template}.php";
            if (file_exists($path)) {
                return $path;
            }
        }

        return __DIR__ . "/../templates/{$template}.php";
    }
}

