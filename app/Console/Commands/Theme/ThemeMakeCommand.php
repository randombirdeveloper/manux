<?php

declare(strict_types=1);

namespace App\Console\Commands\Theme;

use App\Console\CommandInterface;
use App\I18n\Translator;
use App\Security\PathSanitizer;

final class ThemeMakeCommand implements CommandInterface
{
    private Translator $translator;
    private string $themesPath;

    public function __construct(?Translator $translator = null, ?string $themesPath = null)
    {
        $this->translator = $translator ?? new Translator('en', 'en');
        $this->themesPath = $themesPath ?? \App\Core\Path::themes();
    }

    public function getName(): string
    {
        return 'theme:make';
    }

    public function getDescription(): string
    {
        return $this->translator->trans('cli.theme_make_desc');
    }

    public function execute(array $args): int
    {
        $themeSlug = isset($args[0]) ? PathSanitizer::sanitizeFilename((string)$args[0]) : '';
        if ($themeSlug === '') {
            echo $this->translator->trans('cli.error_line', [
                'message' => $this->translator->trans('cli.theme_not_found', ['theme' => '']),
            ]) . PHP_EOL;
            return 1;
        }

        $themeDir = "{$this->themesPath}/{$themeSlug}";
        if (!is_dir($themeDir)) {
            mkdir($themeDir, 0755, true);
        }
        if (!is_dir("{$themeDir}/layouts")) {
            mkdir("{$themeDir}/layouts", 0755, true);
        }
        if (!is_dir("{$themeDir}/assets/css")) {
            mkdir("{$themeDir}/assets/css", 0755, true);
        }
        if (!is_dir("{$themeDir}/assets/js")) {
            mkdir("{$themeDir}/assets/js", 0755, true);
        }

        $manifestFile = "{$themeDir}/theme.json";
        if (!file_exists($manifestFile)) {
            $manifest = [
                'name' => ucfirst($themeSlug) . ' Theme',
                'version' => '1.0.0',
                'parent' => null,
                'supports' => ['page-builder'],
                'regions' => ['header', 'main', 'footer'],
                'defaults' => [
                    'colors' => [
                        'bg' => '#0f172a',
                        'surface' => '#1e293b',
                        'primary' => '#6366f1',
                        'text' => '#f8fafc',
                    ],
                ],
            ];
            file_put_contents($manifestFile, json_encode($manifest, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) . PHP_EOL);
        }

        $layoutFile = "{$themeDir}/layouts/main.php";
        if (!file_exists($layoutFile)) {
            file_put_contents($layoutFile, '<!DOCTYPE html><html><head><meta charset="utf-8"><title><?= e($title ?? "") ?></title></head><body><?= $content ?? "" ?></body></html>' . PHP_EOL);
        }

        echo $this->translator->trans('cli.theme_make_success', [
            'theme' => $themeSlug,
            'path' => $themeDir,
        ]) . PHP_EOL;

        return 0;
    }
}
