<?php

declare(strict_types=1);

namespace App\View\Theme;

use App\View\ThemeCustomizer;

class ThemeCompiler
{
    private ThemeCustomizer $customizer;
    private string $distPath;

    public function __construct(?ThemeCustomizer $customizer = null, ?string $distPath = null)
    {
        $this->customizer = $customizer ?? new ThemeCustomizer();
        $this->distPath = $distPath ?? __DIR__ . '/../../../public/assets/css';
    }

    public function compileThemeCss(string $themeSlug): string
    {
        $dynamicCss = $this->customizer->generateCustomCss($themeSlug);
        $minifiedCss = preg_replace('/\s+/', ' ', $dynamicCss);
        $minifiedCss = str_replace(['; ', ': ', ' {', '{ '], [';', ':', '{', '{'], (string)$minifiedCss);

        if (!is_dir($this->distPath)) {
            @mkdir($this->distPath, 0755, true);
        }

        $filePath = "{$this->distPath}/theme-{$themeSlug}.min.css";
        file_put_contents($filePath, trim((string)$minifiedCss));

        return $filePath;
    }
}

