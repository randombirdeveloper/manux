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
        $previousTheme = $this->themeManager->getActiveTheme();
        try {
            if ($this->themeManager->getThemeManifest($activeTheme) !== null) {
                $this->themeManager->setPreviewTheme($activeTheme);
            }
            return $this->themeManager->resolveTemplate($template);
        } finally {
            $this->themeManager->setPreviewTheme(null);
            if ($previousTheme !== $this->themeManager->getActiveTheme()) {
                $this->themeManager->setActiveTheme($previousTheme);
            }
        }
    }
}
