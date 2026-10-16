<?php

declare(strict_types=1);

namespace App\Application\Admin\Themes;

use App\Adapters\Template\TwigTemplateAdapter;
use App\Application\Contracts\ThemeSelectionRepositoryInterface;
use App\View\TemplateEngine;
use App\View\Theme\ThemeContractRegistry;
use App\View\Theme\ThemeManifest;
use App\View\Theme\ThemePackageValidator;
use App\View\ThemeManager;
use InvalidArgumentException;
use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use Twig\Source;

final class ThemeAdminService
{
    public function __construct(
        private readonly ThemeManager $themeManager,
        private readonly ?ThemeSelectionRepositoryInterface $selectionRepository = null,
        private readonly ?ThemePackageValidator $packageValidator = null
    ) {
    }

    public function getThemes(): array
    {
        $rawThemes = $this->themeManager->getAvailableThemes();
        $themes = [];
        foreach ($rawThemes as $t) {
            $themes[] = [
                'id' => (string)($t['slug'] ?? $t['name'] ?? 'default'),
                'name' => (string)($t['name'] ?? 'Theme'),
                'author' => (string)($t['author'] ?? ''),
                'version' => (string)($t['version'] ?? '1.0.0'),
                'active' => !empty($t['is_active']),
                'api_version' => (string)($t['apiVersion'] ?? ThemeManifest::API_VERSION),
                'engine' => (string)($t['engine'] ?? ThemeManifest::ENGINE),
                'parent' => $t['parent'] ?? null,
                'has_scripts' => in_array('theme.scripts', (array)($t['capabilities'] ?? []), true),
                'signed' => !empty($t['integrity']['signature']),
            ];
        }

        return $themes;
    }

    public function activateTheme(string $themeId): void
    {
        $previousTheme = $this->themeManager->getActiveTheme();
        $manifest = $this->themeManager->getThemeManifest($themeId);
        if ($manifest === null) {
            throw new InvalidArgumentException(__('theme.v5.activation_invalid'));
        }
        $baseDir = $this->themeManager->resolveThemeDirectory(ThemeManifest::BASE_SLUG)
            ?? \App\Core\Path::themes(ThemeManifest::BASE_SLUG);
        $contracts = new ThemeContractRegistry($baseDir);
        try {
            if ($manifest->slug !== ThemeManifest::BASE_SLUG) {
                $validator = $this->packageValidator ?? new ThemePackageValidator($contracts);
                $validator->validateDirectory($manifest->basePath);
                $this->smokeVerifyTemplates($manifest, $contracts);
            }
            if ($this->selectionRepository !== null) {
                $this->selectionRepository->selectTheme($manifest->id, $manifest->slug);
            }
            $this->themeManager->setActiveTheme($manifest->slug);
        } catch (\Throwable $exception) {
            if ($this->themeManager->getThemeManifest($previousTheme) !== null) {
                $this->themeManager->setActiveTheme($previousTheme);
            }
            if ($exception instanceof InvalidArgumentException) {
                throw $exception;
            }
            throw new InvalidArgumentException($exception->getMessage(), 0, $exception);
        }
    }

    private function smokeVerifyTemplates(ThemeManifest $manifest, ThemeContractRegistry $contracts): void
    {
        $templateRoot = $manifest->templateDirectory();
        if (!is_dir($templateRoot)) {
            return;
        }
        $twig = (new TwigTemplateAdapter())->getTwig();
        $isolatedManager = new ThemeManager($manifest->slug, dirname($manifest->basePath));
        $isolatedEngine = new TemplateEngine($isolatedManager);
        $iterator = new RecursiveIteratorIterator(new RecursiveDirectoryIterator($templateRoot));
        foreach ($iterator as $file) {
            if (!$file->isFile() || $file->getExtension() !== 'twig') {
                continue;
            }
            $relative = str_replace('\\', '/', substr($file->getPathname(), strlen($templateRoot) + 1));
            $templateId = substr($relative, 0, -5);
            try {
                $source = new Source((string)file_get_contents($file->getPathname()), $file->getPathname());
                $twig->parse($twig->tokenize($source));
                if (!str_starts_with($templateId, 'plugins/')) {
                    $isolatedEngine->render($templateId, $contracts->sampleData($templateId), null);
                }
            } catch (\Throwable $exception) {
                throw new InvalidArgumentException(
                    __('theme.v5.smoke_render_failed', ['template' => $templateId]) . ' ' . $exception->getMessage(),
                    0,
                    $exception
                );
            }
        }
    }
}
