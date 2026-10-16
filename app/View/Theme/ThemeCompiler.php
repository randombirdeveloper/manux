<?php

declare(strict_types=1);

namespace App\View\Theme;

use App\View\ThemeCustomizer;

class ThemeCompiler
{
    private ThemeCustomizer $customizer;
    private string $distPath;
    private \App\View\ThemeManager $themeManager;

    public function __construct(
        ?ThemeCustomizer $customizer = null,
        ?string $distPath = null,
        ?\App\View\ThemeManager $themeManager = null
    )
    {
        $this->customizer = $customizer ?? new ThemeCustomizer();
        $this->distPath = $distPath ?? \App\Core\Path::public('assets/css');
        $this->themeManager = $themeManager ?? new \App\View\ThemeManager();
    }

    public function compileThemeCss(string $themeSlug): string
    {
        $manifest = $this->themeManager->getThemeManifest($themeSlug);
        if ($manifest === null) {
            throw new \InvalidArgumentException(__('theme.v5.activation_invalid'));
        }
        $resolver = new ThemeTokenResolver($this->themeManager);
        $variables = $resolver->cssVariables($resolver->resolve($themeSlug));
        $tokenCss = ':root{';
        foreach ($variables as $name => $value) {
            $tokenCss .= $name . ':' . $value . ';';
        }
        $tokenCss .= '}';
        $themeCssFile = $manifest->basePath . '/assets/css/theme.css';
        $staticThemeCss = is_file($themeCssFile) ? (string)file_get_contents($themeCssFile) : '';
        $dynamicCss = $this->customizer->generateCustomCss($themeSlug);
        $dynamicCss = $tokenCss . $staticThemeCss . $dynamicCss;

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
