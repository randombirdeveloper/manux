<?php

declare(strict_types=1);

namespace App\View\Theme;

final readonly class ThemeContext
{
    public function __construct(
        public ThemeManifest $theme,
        public ThemeManifest $baseTheme,
        public string $locale = 'en',
        public bool $rightToLeft = false,
        public string $tenantId = 'default',
        public bool $preview = false
    ) {
    }

    public function templateDirectories(): array
    {
        $directories = [$this->theme->templateDirectory(), $this->theme->basePath];
        if ($this->theme->slug !== $this->baseTheme->slug) {
            $directories[] = $this->baseTheme->templateDirectory();
            $directories[] = $this->baseTheme->basePath;
        }
        return array_values(array_unique(array_filter($directories, 'is_dir')));
    }
}
