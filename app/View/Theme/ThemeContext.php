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
        public bool $preview = false,
        public array $parentChain = []
    ) {
    }

    public function templateDirectories(): array
    {
        $chain = $this->parentChain !== [] ? $this->parentChain : [$this->theme];
        $directories = [];
        foreach ($chain as $manifest) {
            if ($manifest instanceof ThemeManifest) {
                $directories[] = $manifest->templateDirectory();
                $directories[] = $manifest->basePath;
            }
        }
        $directories[] = $this->baseTheme->templateDirectory();
        $directories[] = $this->baseTheme->basePath;
        return array_values(array_unique(array_filter($directories, 'is_dir')));
    }
}
