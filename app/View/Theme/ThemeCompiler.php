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
        if (trim($dynamicCss) === '') {
            $dynamicCss = ":root { --color-primary: #6366f1; --color-background: #09090b; --color-surface: #18181b; --color-border: #27272a; --color-text: #f4f4f5; }";
        }

        $minifiedCss = preg_replace('/\s+/', ' ', $dynamicCss);
        $minifiedCss = str_replace(['; ', ': ', ' {', '{ '], [';', ':', '{', '{'], (string)$minifiedCss);

        if (!is_dir($this->distPath)) {
            try {
                mkdir($this->distPath, 0755, true);
            } catch (\Throwable $e) {
                error_log($e->getMessage());
            }
        }

        $filePath = "{$this->distPath}/theme-{$themeSlug}.min.css";
        file_put_contents($filePath, trim((string)$minifiedCss));

        return $filePath;
    }
}

