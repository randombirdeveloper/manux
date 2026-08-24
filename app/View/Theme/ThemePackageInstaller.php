<?php

declare(strict_types=1);

namespace App\View\Theme;

use ZipArchive;

class ThemePackageInstaller
{
    private string $themesPath;

    public function __construct(?string $themesPath = null)
    {
        $this->themesPath = $themesPath ?? __DIR__ . '/../../../themes';
    }

    public function validateManifest(array $manifest): bool
    {
        return !empty($manifest['name']) && !empty($manifest['version']);
    }

    public function installFromZip(string $zipPath): array
    {
        if (!file_exists($zipPath) || !class_exists('ZipArchive')) {
            return ['success' => false, 'message' => __('theme.invalid_package')];
        }

        $zip = new ZipArchive();
        if ($zip->open($zipPath) !== true) {
            return ['success' => false, 'message' => __('theme.invalid_package')];
        }

        $manifestContent = $zip->getFromName('theme.json');
        if (!$manifestContent) {
            $zip->close();
            return ['success' => false, 'message' => __('theme.invalid_package')];
        }

        $manifest = json_decode($manifestContent, true);
        if (!$manifest || !$this->validateManifest($manifest)) {
            $zip->close();
            return ['success' => false, 'message' => __('theme.invalid_package')];
        }

        $themeSlug = strtolower(preg_replace('/[^a-zA-Z0-9_-]/', '', $manifest['name']));
        $targetDir = "{$this->themesPath}/{$themeSlug}";

        if (!is_dir($targetDir)) {
            @mkdir($targetDir, 0755, true);
        }

        $zip->extractTo($targetDir);
        $zip->close();

        return [
            'success' => true,
            'theme_slug' => $themeSlug,
            'message' => __('theme.installed_success', ['theme' => $manifest['name']]),
        ];
    }
}

